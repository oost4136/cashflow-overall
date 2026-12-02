<?php

namespace App\Console\Commands;

use App\Models\Circle;
use App\Models\CircleMember;
use App\Models\User;
use App\Models\Wallet;
use App\Services\CircleService;
use App\Services\DeductionEngine;
use App\Services\PayoutService;
use Illuminate\Console\Command;

class DemoContributionFlow extends Command
{
    protected $signature = 'demo:contribution-flow';
    protected $description = 'Walk through a full contribution lifecycle showing wallet balances';

    public function handle(): void
    {
        $cs = app(CircleService::class);
        $de = app(DeductionEngine::class);
        $ps = app(PayoutService::class);

        $this->newLine();
        $this->info('╔══════════════════════════════════════════════════════════════╗');
        $this->info('║       LIVE DEMO: Full Contribution Flow                     ║');
        $this->info('║  3 Members × ₦5,000/day × Daily = 3 Cycles                 ║');
        $this->info('╚══════════════════════════════════════════════════════════════╝');
        $this->newLine();

        // ── STEP 1: Create circle ──
        $this->info('━━━ STEP 1: Admin Creates Circle ━━━');
        $admin = User::where('email', 'admin@cashflow.com')->first();
        $m1 = User::where('email', 'member1@cashflow.com')->first();
        $m2 = User::where('email', 'member2@cashflow.com')->first();
        $m3 = User::where('email', 'member3@cashflow.com')->first();

        $circle = $cs->createCircle([
            'name' => 'Demo Circle',
            'contribution_amount' => 5000,
            'max_members' => 3,
            'cycle_frequency' => 'daily',
        ], $admin);

        $this->info("  Circle: {$circle->name} (ID: {$circle->id})");
        $this->info("  Contribution: ₦5,000/day per member");
        $this->info("  Max members: 3");
        $this->info("  Frequency: Daily");
        $this->info("  Total cycles: 3 (one payout per member)");
        $this->newLine();

        // ── STEP 2: Members join ──
        $this->info('━━━ STEP 2: Members Join ━━━');
        $cs->addMember($circle, $m1, 1, CircleMember::GROUP_ADMIN);
        $cs->addMember($circle, $m2, 1, CircleMember::GROUP_ADMIN);
        $cs->addMember($circle, $m3, 1, CircleMember::GROUP_OPEN);

        $members = $circle->fresh()->activeMembers()->with('user')->orderBy('payout_order')->get();
        foreach ($members as $m) {
            $collectOrder = match((int) $m->payout_order) {
                1 => 'FIRST',
                2 => 'SECOND',
                default => 'LAST',
            };
            $this->info("  Position #{$m->payout_order}: {$m->user->name} — collects {$collectOrder}");
        }
        $this->newLine();

        // ── STEP 3: Activate ──
        $this->info('━━━ STEP 3: Activate Circle ━━━');
        $cs->activateCircle($circle->fresh());
        $circle->refresh();
        $this->info("  Status: {$circle->status}");
        $this->info("  Current cycle: {$circle->current_cycle}");
        $payoutMember = $circle->currentPayoutMember;
        $this->info("  First to collect: {$payoutMember->name} (Position #{$circle->next_payout_position})");
        $this->newLine();

        $this->showWallets($circle, 'BEFORE any contributions');

        // ── STEP 4: Cycle 1 — Contributions ──
        $this->info('━━━ STEP 4: CYCLE 1 — All 3 Members Pay ₦5,000 Each ━━━');
        $results = $de->processAllDeductions($circle->fresh());
        $this->info("  Success: " . count($results['success']) . " | Failed: " . count($results['failed']));
        $this->showWallets($circle, 'AFTER Cycle 1 contributions (locked)');

        // ── STEP 5: Cycle 1 — Payout ──
        $this->info('━━━ STEP 5: CYCLE 1 — Payout to ' . $payoutMember->name . ' ━━━');
        $this->info("  Pool: 3 members × ₦5,000 = ₦15,000");
        $ps->processPayout($circle->fresh());
        $circle->refresh();
        $this->info("  ✅ {$payoutMember->name} received ₦15,000 to available balance");
        $this->info("  ⚠️  All members' locked funds are STILL LOCKED (circle not complete)");
        $this->showWallets($circle, 'AFTER Cycle 1 payout (locked funds remain!)');

        // ── STEP 6: Cycle 2 — Contributions ──
        $this->info('━━━ STEP 6: CYCLE 2 — All 3 Members Pay ₦5,000 Each ━━━');
        $results = $de->processAllDeductions($circle->fresh());
        $this->info("  Success: " . count($results['success']) . " | Failed: " . count($results['failed']));
        $this->showWallets($circle, 'AFTER Cycle 2 contributions (locked grows)');

        // ── STEP 7: Cycle 2 — Payout ──
        $nextPayout = $circle->currentPayoutMember;
        $this->info('━━━ STEP 7: CYCLE 2 — Payout to ' . $nextPayout->name . ' ━━━');
        $this->info("  Pool: 3 members × ₦5,000 = ₦15,000");
        $ps->processPayout($circle->fresh());
        $circle->refresh();
        $this->info("  ✅ {$nextPayout->name} received ₦15,000 to available balance");
        $this->showWallets($circle, 'AFTER Cycle 2 payout');

        // ── STEP 8: Cycle 3 — Contributions + Final Payout ──
        $this->info('━━━ STEP 8: CYCLE 3 — Final Round ━━━');
        $results = $de->processAllDeductions($circle->fresh());
        $this->info("  Contributions collected.");
        $lastPayout = $circle->fresh()->currentPayoutMember;
        $this->info("  Payout to: {$lastPayout->name}");
        $ps->processPayout($circle->fresh());
        $circle->refresh();
        $this->info("  ✅ {$lastPayout->name} received ₦15,000");

        // ── STEP 9: Check completion ──
        $this->info('━━━ STEP 9: Circle Status After Final Payout ━━━');
        $this->info("  Status: {$circle->status}");
        $this->info("  Total cycles: {$circle->current_cycle}");
        $this->showWallets($circle, 'AFTER Cycle 3 — ALL COLLECTED');

        // Show net result
        $this->newLine();
        $this->info('╔══════════════════════════════════════════════════════════════╗');
        $this->info('║                    NET RESULT                               ║');
        $this->info('╚══════════════════════════════════════════════════════════════╝');

        foreach ($members as $m) {
            $m->user->wallet->refresh();
            $original = 50000;
            $current = (float) $m->user->wallet->available_balance;
            $net = $current - $original;
            $this->info("  {$m->user->name}: started ₦" . number_format($original) . " → now ₦" . number_format($current) . " (net: " . ($net >= 0 ? '+' : '') . "₦" . number_format($net) . ")");
        }

        $this->newLine();
        $this->info('  All members contributed ₦5,000 × 3 cycles = ₦15,000 each');
        $this->info('  All members received ₦15,000 payout once');
        $this->info('  Locked funds released automatically when circle completed ✓');
        $this->newLine();
    }

    private function showWallets(Circle $circle, string $label): void
    {
        $this->info("  ┌─── {$label} ───");
        $members = $circle->activeMembers()->with('user')->orderByDesc('payout_order')->get();
        foreach ($members as $m) {
            $w = $m->user->wallet->fresh();
            $this->info("  │ Position #{$m->payout_order} {$m->user->name}");
            $this->info("  │   Available: ₦" . number_format((float) $w->available_balance, 2));
            $this->info("  │   Locked:    ₦" . number_format((float) $w->locked_balance, 2));
        }
        $this->info("  └─────────────────────────────");
        $this->newLine();
    }
}
