<?php

namespace Tests\Unit;

use App\Models\Circle;
use App\Models\CircleMember;
use App\Models\Ledger;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Wallet;
use App\Services\CircleService;
use App\Services\LedgerService;
use App\Services\PayoutService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PayoutServiceTest extends TestCase
{
    use RefreshDatabase;

    private PayoutService $payoutService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->payoutService = app(PayoutService::class);
    }

    private function createActiveCircleWithContributions(int $memberCount = 3): Circle
    {
        $creator = User::factory()->create();
        Wallet::create(['user_id' => $creator->id, 'available_balance' => 50000]);

        $circleService = new CircleService();
        $circle = $circleService->createCircle([
            'name' => 'Payout Test',
            'contribution_amount' => 5000,
            'max_members' => 20,
            'cycle_frequency' => 'monthly',
        ], $creator);

        $members = [$creator];
        $circleService->joinCircle($circle, $creator);

        for ($i = 0; $i < $memberCount - 1; $i++) {
            $member = User::factory()->create();
            Wallet::create(['user_id' => $member->id, 'available_balance' => 50000]);
            $circleService->joinCircle($circle, $member);
            $members[] = $member;
        }

        $circleService->activateCircle($circle->fresh());

        foreach ($members as $member) {
            $wallet = $member->wallet;
            $wallet->lock(5000);

            Ledger::create([
                'circle_id' => $circle->id,
                'user_id' => $member->id,
                'type' => Ledger::TYPE_CONTRIBUTION,
                'amount' => 5000,
                'cycle_number' => 1,
                'reference' => Ledger::generateReference(),
                'description' => 'Test contribution',
            ]);
        }

        return $circle->fresh();
    }

    public function test_process_payout_credits_payout_member(): void
    {
        $circle = $this->createActiveCircleWithContributions(3);
        $payoutMember = $circle->currentPayoutMember;

        $this->payoutService->processPayout($circle);

        $payoutMember->wallet->refresh();
        $expectedPayout = 3 * 5000;

        // Payout member started with 50000, had 5000 locked (available=45000), received 15000 payout
        $this->assertEquals(45000 + $expectedPayout, (float) $payoutMember->wallet->available_balance);

        $this->assertDatabaseHas('transactions', [
            'wallet_id' => $payoutMember->wallet->id,
            'type' => Transaction::TYPE_CREDIT,
            'amount' => $expectedPayout,
        ]);

        $this->assertDatabaseHas('ledgers', [
            'circle_id' => $circle->id,
            'user_id' => $payoutMember->id,
            'type' => Ledger::TYPE_PAYOUT,
            'amount' => $expectedPayout,
        ]);
    }

    public function test_process_payout_consumes_locked_contributions(): void
    {
        $circle = $this->createActiveCircleWithContributions(2);

        $payoutMemberId = $circle->current_payout_member_id;
        $totalPool = 2 * 5000;

        $this->payoutService->processPayout($circle);

        foreach ($circle->members()->with('user')->get() as $member) {
            $member->user->wallet->refresh();
            // Contributions are consumed by the payout, not released again later
            $this->assertEquals(0, (float) $member->user->wallet->locked_balance);

            if ($member->user_id === $payoutMemberId) {
                // Payout member: 50000 - 5000 locked + 10000 payout = 55000
                $this->assertEquals(50000 - 5000 + $totalPool, (float) $member->user->wallet->available_balance);
            } else {
                // Non-payout member: 50000 - 5000 locked = 45000
                $this->assertEquals(45000, (float) $member->user->wallet->available_balance);
            }
        }
    }

    public function test_process_payout_conserves_total_wallet_balance(): void
    {
        $circle = $this->createActiveCircleWithContributions(3);
        $userIds = $circle->members()->pluck('user_id')->all();

        $totalBalance = function () use ($userIds): float {
            return (float) Wallet::whereIn('user_id', $userIds)
                ->get()
                ->sum(fn (Wallet $wallet) => (float) $wallet->available_balance + (float) $wallet->locked_balance);
        };

        $before = $totalBalance();

        $this->payoutService->processPayout($circle);

        $this->assertEquals($before, $totalBalance());
    }

    public function test_process_payout_advances_cycle(): void
    {
        $circle = $this->createActiveCircleWithContributions(3);

        $this->payoutService->processPayout($circle);

        $circle->refresh();
        $this->assertEquals(2, $circle->current_cycle);
        $this->assertNotNull($circle->next_cycle_due_at);
    }

    public function test_emergency_payout_only_admin(): void
    {
        $circle = $this->createActiveCircleWithContributions(3);
        $nonAdmin = User::factory()->create();

        try {
            $this->payoutService->emergencyPayout($circle, $nonAdmin);
            $this->fail('Expected exception was not thrown.');
        } catch (\Exception $e) {
            $this->assertStringContainsString('Only admins', $e->getMessage());
        }
    }

    public function test_get_next_payout_date(): void
    {
        $circle = $this->createActiveCircleWithContributions(3);

        $date = $this->payoutService->getNextPayoutDate($circle);

        $this->assertNotNull($date);
        $this->assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2}$/', $date);
    }

    public function test_get_payout_calendar_returns_correct_structure(): void
    {
        $circle = $this->createActiveCircleWithContributions(3);

        $calendar = $this->payoutService->getPayoutCalendar($circle);

        $totalMembers = $circle->activeMembers()->count();
        $this->assertCount($totalMembers, $calendar);
        $this->assertArrayHasKey('cycle', $calendar[0]);
        $this->assertArrayHasKey('member', $calendar[0]);
        $this->assertArrayHasKey('date', $calendar[0]);
        $this->assertArrayHasKey('amount', $calendar[0]);
        $this->assertArrayHasKey('is_current', $calendar[0]);
        $this->assertTrue($calendar[0]['is_current']);
    }
}
