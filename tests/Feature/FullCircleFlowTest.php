<?php

namespace Tests\Feature;

use App\Models\Circle;
use App\Models\CircleMember;
use App\Models\Ledger;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Wallet;
use App\Services\CircleService;
use App\Services\DeductionEngine;
use App\Services\PayoutService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FullCircleFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_full_flow_join_contribute_payout_cycle(): void
    {
        $circleService = new CircleService();
        $deductionEngine = new DeductionEngine();
        $payoutService = app(PayoutService::class);

        $creator = User::factory()->create();
        Wallet::create(['user_id' => $creator->id, 'available_balance' => 100000]);
        $creatorStartingBalance = 100000;

        $member1 = User::factory()->create();
        Wallet::create(['user_id' => $member1->id, 'available_balance' => 50000]);

        $circle = $circleService->createCircle([
            'name' => 'Full Flow Test',
            'contribution_amount' => 10000,
            'max_members' => 5,
            'cycle_frequency' => 'monthly',
        ], $creator);

        $circleService->joinCircle($circle, $creator);
        $circleService->joinCircle($circle, $member1);

        $this->assertEquals(2, $circle->fresh()->members()->count());

        $creatorStartingAvailable = (float) $creator->wallet->available_balance;
        $member1StartingAvailable = (float) $member1->wallet->available_balance;

        $circleService->activateCircle($circle->fresh());
        $circle->refresh();

        $this->assertEquals(Circle::STATUS_ACTIVE, $circle->status);
        $this->assertEquals(1, $circle->current_cycle);
        $this->assertNotNull($circle->current_payout_member_id);

        $results = $deductionEngine->processAllDeductions($circle);

        $this->assertCount(2, $results['success']);
        $this->assertCount(0, $results['failed']);

        foreach ($circle->activeMembers()->get() as $member) {
            $wallet = $member->user->wallet->fresh();
            $this->assertEquals(10000, (float) $wallet->locked_balance);
        }

        $this->assertDatabaseCount('ledgers', 2);

        $payoutMemberId = $circle->current_payout_member_id;
        $payoutMember = User::find($payoutMemberId);
        $totalPool = 2 * 10000;

        $payoutService->processPayout($circle);

        $circle->refresh();
        $payoutMember->wallet->refresh();

        $startingBalance = $payoutMember->id === $creator->id ? $creatorStartingAvailable : $member1StartingAvailable;
        $this->assertEquals($startingBalance - 10000 + $totalPool, (float) $payoutMember->wallet->available_balance);

        $this->assertEquals(2, $circle->current_cycle);

        // Contributions are consumed by the payout
        foreach ($circle->activeMembers()->get() as $member) {
            $wallet = $member->user->wallet->fresh();
            $this->assertEquals(0, (float) $wallet->locked_balance);
        }

        $ledgerEntries = Ledger::where('circle_id', $circle->id)->get();
        $this->assertTrue($ledgerEntries->contains('type', Ledger::TYPE_CONTRIBUTION));
        $this->assertTrue($ledgerEntries->contains('type', Ledger::TYPE_PAYOUT));
        $this->assertFalse($ledgerEntries->contains('type', Ledger::TYPE_RELEASE));
    }

    public function test_full_flow_with_default_and_penalty(): void
    {
        $circleService = new CircleService();
        $deductionEngine = new DeductionEngine();

        $creator = User::factory()->create();
        Wallet::create(['user_id' => $creator->id, 'available_balance' => 50000]);

        $richMember = User::factory()->create();
        Wallet::create(['user_id' => $richMember->id, 'available_balance' => 50000]);

        $poorMember = User::factory()->create();
        Wallet::create(['user_id' => $poorMember->id, 'available_balance' => 500]);

        $circle = $circleService->createCircle([
            'name' => 'Default Test',
            'contribution_amount' => 5000,
            'max_members' => 8,
            'cycle_frequency' => 'monthly',
        ], $creator);

        $circleService->joinCircle($circle, $creator);
        $circleService->joinCircle($circle, $richMember);
        $circleService->joinCircle($circle, $poorMember);
        $circleService->activateCircle($circle->fresh());

        $results = $deductionEngine->processAllDeductions($circle->fresh());

        $this->assertContains($creator->id, $results['success']);
        $this->assertContains($richMember->id, $results['success']);
        $this->assertContains($poorMember->id, $results['failed']);

        $poorMemberCircleMember = CircleMember::where('circle_id', $circle->id)
            ->where('user_id', $poorMember->id)->first();
        $this->assertEquals(CircleMember::STATUS_DEFAULTED, $poorMemberCircleMember->status);

        $deductionEngine->applyPenalty($circle, $poorMemberCircleMember);

        $poorMember->wallet->refresh();
        $this->assertLessThanOrEqual(500, (float) $poorMember->wallet->available_balance);

        $this->assertDatabaseHas('ledgers', [
            'circle_id' => $circle->id,
            'user_id' => $poorMember->id,
            'type' => Ledger::TYPE_PENALTY,
        ]);
    }

    public function test_full_flow_with_accumulation(): void
    {
        $circleService = new CircleService();
        $deductionEngine = new DeductionEngine();
        $payoutService = app(PayoutService::class);

        $creator = User::factory()->create();
        Wallet::create(['user_id' => $creator->id, 'available_balance' => 50000]);

        $member1 = User::factory()->create();
        Wallet::create(['user_id' => $member1->id, 'available_balance' => 50000]);

        $member2 = User::factory()->create();
        Wallet::create(['user_id' => $member2->id, 'available_balance' => 50000]);

        $circle = $circleService->createCircle([
            'name' => 'Accumulation Test',
            'contribution_amount' => 1000,
            'max_members' => 6,
            'cycle_frequency' => 'daily',
            'payout_every_n_cycles' => 5,
        ], $creator);

        $circleService->addMember($circle, $creator, 1, CircleMember::GROUP_ADMIN);
        $circleService->addMember($circle, $member1, 1, CircleMember::GROUP_ADMIN);
        $circleService->addMember($circle, $member2, 1, CircleMember::GROUP_OPEN);
        $circleService->activateCircle($circle->fresh());
        $circle->refresh();

        $this->assertEquals(3, $circle->activeMembers()->count());
        $this->assertEquals(0, $circle->accumulated_cycles);
        $this->assertEquals(5, $circle->payout_every_n_cycles);
        $this->assertEquals(15, $circle->getTotalCycles());

        // Simulate 4 accumulation cycles (no payout)
        for ($i = 0; $i < 4; $i++) {
            $results = $deductionEngine->processAllDeductions($circle->fresh());
            $this->assertCount(3, $results['success']);

            $circleService->advanceCycle($circle->fresh());
            $circle->refresh();
        }

        $this->assertEquals(5, $circle->current_cycle);
        $this->assertEquals(4, $circle->accumulated_cycles);

        // Cycle 5 - should trigger payout
        $results = $deductionEngine->processAllDeductions($circle->fresh());
        $this->assertCount(3, $results['success']);

        $payoutService->processPayout($circle->fresh());
        $circle->refresh();

        $this->assertEquals(6, $circle->current_cycle);
        $this->assertEquals(0, $circle->accumulated_cycles);

        // First payout member should have received 5 cycles × 3 members × 1000
        $totalPool = 5 * 3 * 1000;
        $this->assertDatabaseHas('ledgers', [
            'circle_id' => $circle->id,
            'type' => Ledger::TYPE_PAYOUT,
            'amount' => $totalPool,
        ]);

        // Accumulated contributions are consumed by the payout
        foreach ($circle->activeMembers()->get() as $member) {
            $wallet = $member->user->wallet->fresh();
            $this->assertEquals(0, (float) $wallet->locked_balance);
        }
    }

    public function test_full_flow_with_commission(): void
    {
        $circleService = new CircleService();
        $deductionEngine = new DeductionEngine();
        $payoutService = app(PayoutService::class);

        $creator = User::factory()->create();
        Wallet::create(['user_id' => $creator->id, 'available_balance' => 100000]);

        $member1 = User::factory()->create();
        Wallet::create(['user_id' => $member1->id, 'available_balance' => 50000]);

        $circle = $circleService->createCircle([
            'name' => 'Commission Test',
            'contribution_amount' => 10000,
            'max_members' => 5,
            'cycle_frequency' => 'monthly',
            'commission_rate' => 5,
        ], $creator);

        $circleService->joinCircle($circle, $creator);
        $circleService->joinCircle($circle, $member1);
        $circleService->activateCircle($circle->fresh());

        $payoutMemberId = $circle->fresh()->current_payout_member_id;
        $payoutMember = User::find($payoutMemberId);
        $payoutMemberStartingAvailable = (float) $payoutMember->wallet->fresh()->available_balance;

        $deductionEngine->processAllDeductions($circle->fresh());

        $payoutService->processPayout($circle->fresh());

        $this->assertDatabaseHas('ledgers', [
            'circle_id' => $circle->id,
            'type' => Ledger::TYPE_COMMISSION,
        ]);

        $totalPool = 2 * 10000;
        $expectedCommission = $totalPool * 0.05;
        $expectedPayout = $totalPool - $expectedCommission;

        // Payout member: started with X, contributed 10000 (locked), received payout
        $payoutMember->wallet->refresh();
        $this->assertEquals($payoutMemberStartingAvailable - 10000 + $expectedPayout, (float) $payoutMember->wallet->available_balance);
    }

    public function test_full_flow_with_flat_commission(): void
    {
        $circleService = new CircleService();
        $deductionEngine = new DeductionEngine();
        $payoutService = app(PayoutService::class);

        $creator = User::factory()->create();
        Wallet::create(['user_id' => $creator->id, 'available_balance' => 100000]);

        $member1 = User::factory()->create();
        Wallet::create(['user_id' => $member1->id, 'available_balance' => 50000]);

        $circle = $circleService->createCircle([
            'name' => 'Flat Commission Test',
            'contribution_amount' => 10000,
            'max_members' => 5,
            'cycle_frequency' => 'monthly',
            'commission_type' => 'flat',
            'commission_amount' => 2000,
        ], $creator);

        $circleService->joinCircle($circle, $creator);
        $circleService->joinCircle($circle, $member1);
        $circleService->activateCircle($circle->fresh());

        $payoutMemberId = $circle->fresh()->current_payout_member_id;
        $payoutMember = User::find($payoutMemberId);
        $payoutMemberStartingAvailable = (float) $payoutMember->wallet->fresh()->available_balance;

        $deductionEngine->processAllDeductions($circle->fresh());
        $payoutService->processPayout($circle->fresh());

        $totalPool = 2 * 10000;
        $expectedPayout = $totalPool - 2000;

        $this->assertDatabaseHas('ledgers', [
            'circle_id' => $circle->id,
            'type' => Ledger::TYPE_COMMISSION,
            'amount' => 2000,
        ]);

        $payoutMember->wallet->refresh();
        $this->assertEquals($payoutMemberStartingAvailable - 10000 + $expectedPayout, (float) $payoutMember->wallet->available_balance);
    }

    public function test_full_flow_without_commission_or_penalty(): void
    {
        $circleService = new CircleService();
        $deductionEngine = new DeductionEngine();
        $payoutService = app(PayoutService::class);

        $creator = User::factory()->create();
        Wallet::create(['user_id' => $creator->id, 'available_balance' => 100000]);

        $member1 = User::factory()->create();
        Wallet::create(['user_id' => $member1->id, 'available_balance' => 50000]);

        $circle = $circleService->createCircle([
            'name' => 'No Fee Test',
            'contribution_amount' => 10000,
            'max_members' => 5,
            'cycle_frequency' => 'monthly',
            'penalty_type' => 'none',
            'commission_type' => 'none',
        ], $creator);

        $this->assertEquals('none', $circle->fresh()->penalty_type);
        $this->assertEquals('none', $circle->fresh()->commission_type);

        $circleService->joinCircle($circle, $creator);
        $circleService->joinCircle($circle, $member1);
        $circleService->activateCircle($circle->fresh());

        // Force a default: member1 wallet emptied after activation so auto-deduction fails
        $defaultedMember = User::find($member1->id);
        $defaultedMember->wallet->update(['available_balance' => 0]);

        $deductionEngine->processAllDeductions($circle->fresh());

        // No penalty ledger rows should exist even though a member defaulted
        $this->assertDatabaseMissing('ledgers', [
            'circle_id' => $circle->id,
            'type' => Ledger::TYPE_PENALTY,
        ]);

        $payoutService->processPayout($circle->fresh());

        // Defaulted member is inactive, so pool = remaining active member only
        $totalPool = 1 * 10000;
        $this->assertDatabaseHas('ledgers', [
            'circle_id' => $circle->id,
            'type' => Ledger::TYPE_PAYOUT,
            'amount' => $totalPool,
        ]);
        $this->assertDatabaseMissing('ledgers', [
            'circle_id' => $circle->id,
            'type' => Ledger::TYPE_COMMISSION,
        ]);
    }
}
