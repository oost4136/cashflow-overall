<?php

namespace Tests\Unit;

use App\Models\Circle;
use App\Models\CircleMember;
use App\Models\Ledger;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Wallet;
use App\Services\CircleService;
use App\Services\DeductionEngine;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DeductionEngineTest extends TestCase
{
    use RefreshDatabase;

    private DeductionEngine $engine;

    protected function setUp(): void
    {
        parent::setUp();
        $this->engine = new DeductionEngine();
    }

    private function createActiveCircleWithMember(float $walletBalance = 50000): array
    {
        $creator = User::factory()->create();
        Wallet::create(['user_id' => $creator->id, 'available_balance' => $walletBalance]);

        $circleService = new CircleService();
        $circle = $circleService->createCircle([
            'name' => 'Deduction Test',
            'contribution_amount' => 5000,
            'max_members' => 5,
            'cycle_frequency' => 'monthly',
        ], $creator);

        $member = User::factory()->create();
        Wallet::create(['user_id' => $member->id, 'available_balance' => $walletBalance]);
        $circleService->joinCircle($circle, $member);

        $secondMember = User::factory()->create();
        Wallet::create(['user_id' => $secondMember->id, 'available_balance' => $walletBalance]);
        $circleService->joinCircle($circle, $secondMember);

        $circleService->activateCircle($circle->fresh());

        return ['circle' => $circle->fresh(), 'member' => $member];
    }

    public function test_process_deduction_locks_funds(): void
    {
        ['circle' => $circle, 'member' => $member] = $this->createActiveCircleWithMember(50000);

        $circleMember = CircleMember::where('circle_id', $circle->id)
            ->where('user_id', $member->id)->first();

        $result = $this->engine->processDeduction($circle, $circleMember);

        $this->assertTrue($result);

        $member->wallet->refresh();
        $this->assertEquals(45000, (float) $member->wallet->available_balance);
        $this->assertEquals(5000, (float) $member->wallet->locked_balance);

        $this->assertDatabaseHas('ledgers', [
            'circle_id' => $circle->id,
            'user_id' => $member->id,
            'type' => Ledger::TYPE_CONTRIBUTION,
            'amount' => 5000,
        ]);

        $this->assertDatabaseHas('transactions', [
            'wallet_id' => $member->wallet->id,
            'type' => Transaction::TYPE_DEBIT,
            'amount' => 5000,
        ]);
    }

    public function test_process_deduction_fails_with_insufficient_funds(): void
    {
        ['circle' => $circle, 'member' => $member] = $this->createActiveCircleWithMember(100);

        $circleMember = CircleMember::where('circle_id', $circle->id)
            ->where('user_id', $member->id)->first();

        $result = $this->engine->processDeduction($circle, $circleMember);

        $this->assertFalse($result);
        $this->assertDatabaseHas('circle_members', [
            'circle_id' => $circle->id,
            'user_id' => $member->id,
            'status' => CircleMember::STATUS_DEFAULTED,
        ]);
    }

    public function test_defaulted_member_is_retried_and_reactivated(): void
    {
        ['circle' => $circle, 'member' => $member] = $this->createActiveCircleWithMember(100);

        $circleMember = CircleMember::where('circle_id', $circle->id)
            ->where('user_id', $member->id)->first();

        $this->assertFalse($this->engine->processDeduction($circle, $circleMember));
        $this->assertEquals(CircleMember::STATUS_DEFAULTED, $circleMember->fresh()->status);
        $this->assertEquals(1, $circleMember->fresh()->defaults_count);

        $member->wallet->credit(5000);

        $this->assertTrue($this->engine->processDeduction($circle, $circleMember->fresh()));
        $this->assertEquals(CircleMember::STATUS_ACTIVE, $circleMember->fresh()->status);
        $this->assertEquals(0, $circleMember->fresh()->defaults_count);
        $this->assertEquals(5000, (float) $member->wallet->fresh()->locked_balance);
    }

    public function test_three_defaults_remove_member_from_deductions(): void
    {
        ['circle' => $circle, 'member' => $member] = $this->createActiveCircleWithMember(100);

        $circleMember = CircleMember::where('circle_id', $circle->id)
            ->where('user_id', $member->id)->first();

        for ($cycle = 1; $cycle <= 3; $cycle++) {
            $circle->update(['current_cycle' => $cycle]);
            $this->engine->processDeduction($circle, $circleMember->fresh());
        }

        $this->assertEquals(CircleMember::STATUS_INACTIVE, $circleMember->fresh()->status);
        $this->assertEquals(3, $circleMember->fresh()->defaults_count);
        $this->assertNotContains($member->id, $this->engine->processAllDeductions($circle->fresh())['failed']);
    }

    public function test_process_all_deductions_returns_results(): void
    {
        $creator = User::factory()->create();
        Wallet::create(['user_id' => $creator->id, 'available_balance' => 50000]);

        $circleService = new CircleService();
        $circle = $circleService->createCircle([
            'name' => 'Multi',
            'contribution_amount' => 5000,
            'max_members' => 5,
            'cycle_frequency' => 'monthly',
        ], $creator);

        $rich = User::factory()->create();
        Wallet::create(['user_id' => $rich->id, 'available_balance' => 50000]);
        $circleService->joinCircle($circle, $rich);

        $poor = User::factory()->create();
        Wallet::create(['user_id' => $poor->id, 'available_balance' => 100]);
        $circleService->joinCircle($circle, $poor);

        $circleService->activateCircle($circle->fresh());

        $results = $this->engine->processAllDeductions($circle->fresh());

        $this->assertContains($rich->id, $results['success']);
        $this->assertContains($poor->id, $results['failed']);
    }

    public function test_apply_penalty_debits_wallet(): void
    {
        ['circle' => $circle, 'member' => $member] = $this->createActiveCircleWithMember(50000);

        $circleMember = CircleMember::where('circle_id', $circle->id)
            ->where('user_id', $member->id)->first();

        $this->engine->applyPenalty($circle, $circleMember);

        $member->wallet->refresh();
        $penaltyAmount = 5000 * 0.10;
        $this->assertEquals(50000 - $penaltyAmount, (float) $member->wallet->available_balance);

        $this->assertDatabaseHas('ledgers', [
            'circle_id' => $circle->id,
            'user_id' => $member->id,
            'type' => Ledger::TYPE_PENALTY,
            'amount' => $penaltyAmount,
        ]);
    }

    private function createActiveCircleWithFee(array $feeData): array
    {
        $creator = User::factory()->create();
        Wallet::create(['user_id' => $creator->id, 'available_balance' => 50000]);

        $circleService = new CircleService();
        $circle = $circleService->createCircle(array_merge([
            'name' => 'Fee Test',
            'contribution_amount' => 5000,
            'max_members' => 5,
            'cycle_frequency' => 'monthly',
        ], $feeData), $creator);

        $member = User::factory()->create();
        Wallet::create(['user_id' => $member->id, 'available_balance' => 50000]);
        $circleService->joinCircle($circle, $member);

        $secondMember = User::factory()->create();
        Wallet::create(['user_id' => $secondMember->id, 'available_balance' => 50000]);
        $circleService->joinCircle($circle, $secondMember);

        $circleService->activateCircle($circle->fresh());

        return ['circle' => $circle->fresh(), 'member' => $member];
    }

    public function test_apply_flat_penalty_debits_wallet(): void
    {
        ['circle' => $circle, 'member' => $member] = $this->createActiveCircleWithFee([
            'penalty_type' => 'flat',
            'penalty_amount' => 750,
        ]);

        $circleMember = CircleMember::where('circle_id', $circle->id)
            ->where('user_id', $member->id)->first();

        $this->engine->applyPenalty($circle, $circleMember);

        $member->wallet->refresh();
        $this->assertEquals(49250, (float) $member->wallet->available_balance);

        $this->assertDatabaseHas('ledgers', [
            'circle_id' => $circle->id,
            'user_id' => $member->id,
            'type' => Ledger::TYPE_PENALTY,
            'amount' => 750,
        ]);
    }

    public function test_apply_penalty_is_skipped_when_penalty_type_is_none(): void
    {
        ['circle' => $circle, 'member' => $member] = $this->createActiveCircleWithFee([
            'penalty_type' => 'none',
        ]);

        $circleMember = CircleMember::where('circle_id', $circle->id)
            ->where('user_id', $member->id)->first();

        $this->engine->applyPenalty($circle, $circleMember);

        $member->wallet->refresh();
        $this->assertEquals(50000, (float) $member->wallet->available_balance);

        $this->assertDatabaseMissing('ledgers', [
            'circle_id' => $circle->id,
            'user_id' => $member->id,
            'type' => Ledger::TYPE_PENALTY,
        ]);
    }
}
