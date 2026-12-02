<?php

namespace Tests\Unit;

use App\Models\Circle;
use App\Models\CircleMember;
use App\Models\Ledger;
use App\Models\User;
use App\Models\Wallet;
use App\Services\LedgerService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LedgerServiceTest extends TestCase
{
    use RefreshDatabase;

    private LedgerService $ledgerService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->ledgerService = new LedgerService();
    }

    public function test_get_circle_ledger_returns_entries(): void
    {
        $circle = Circle::factory()->create();
        Ledger::factory()->create(['circle_id' => $circle->id, 'type' => Ledger::TYPE_CONTRIBUTION, 'amount' => 5000]);
        Ledger::factory()->create(['circle_id' => $circle->id, 'type' => Ledger::TYPE_PAYOUT, 'amount' => 15000]);

        $ledger = $this->ledgerService->getCircleLedger($circle);

        $this->assertCount(2, $ledger);
    }

    public function test_get_circle_ledger_filters_by_cycle(): void
    {
        $circle = Circle::factory()->create();
        Ledger::factory()->create(['circle_id' => $circle->id, 'cycle_number' => 1]);
        Ledger::factory()->create(['circle_id' => $circle->id, 'cycle_number' => 2]);

        $ledger = $this->ledgerService->getCircleLedger($circle, cycleNumber: 1);

        $this->assertCount(1, $ledger);
    }

    public function test_get_user_circle_ledger(): void
    {
        $circle = Circle::factory()->create();
        $user = User::factory()->create();
        Ledger::factory()->create(['circle_id' => $circle->id, 'user_id' => $user->id]);
        Ledger::factory()->create(['circle_id' => $circle->id]);

        $ledger = $this->ledgerService->getUserCircleLedger($circle, $user);

        $this->assertCount(1, $ledger);
    }

    public function test_get_cycle_summary(): void
    {
        $circle = Circle::factory()->create();
        $user = User::factory()->create();

        Ledger::factory()->create(['circle_id' => $circle->id, 'user_id' => $user->id, 'type' => Ledger::TYPE_CONTRIBUTION, 'amount' => 5000, 'cycle_number' => 1]);
        Ledger::factory()->create(['circle_id' => $circle->id, 'user_id' => $user->id, 'type' => Ledger::TYPE_PAYOUT, 'amount' => 15000, 'cycle_number' => 1]);
        Ledger::factory()->create(['circle_id' => $circle->id, 'user_id' => $user->id, 'type' => Ledger::TYPE_PENALTY, 'amount' => 500, 'cycle_number' => 1]);

        $summary = $this->ledgerService->getCycleSummary($circle, 1);

        $this->assertEquals(5000, $summary['total_contributions']);
        $this->assertEquals(15000, $summary['total_payouts']);
        $this->assertEquals(500, $summary['total_penalties']);
        $this->assertEquals(5000 - 15000 + 500, $summary['net']);
    }

    public function test_get_total_contributed_by_user(): void
    {
        $circle = Circle::factory()->create();
        $user = User::factory()->create();

        Ledger::factory()->create(['circle_id' => $circle->id, 'user_id' => $user->id, 'type' => Ledger::TYPE_CONTRIBUTION, 'amount' => 5000]);
        Ledger::factory()->create(['circle_id' => $circle->id, 'user_id' => $user->id, 'type' => Ledger::TYPE_CONTRIBUTION, 'amount' => 5000]);

        $total = $this->ledgerService->getTotalContributedByUser($user, $circle);

        $this->assertEquals(10000, $total);
    }

    public function test_get_total_paid_to_user(): void
    {
        $circle = Circle::factory()->create();
        $user = User::factory()->create();

        Ledger::factory()->create(['circle_id' => $circle->id, 'user_id' => $user->id, 'type' => Ledger::TYPE_PAYOUT, 'amount' => 15000]);

        $total = $this->ledgerService->getTotalPaidToUser($user, $circle);

        $this->assertEquals(15000, $total);
    }

    public function test_ledger_reference_is_unique(): void
    {
        $ref1 = Ledger::generateReference();
        $ref2 = Ledger::generateReference();

        $this->assertNotEquals($ref1, $ref2);
    }
}
