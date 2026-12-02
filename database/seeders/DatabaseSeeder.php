<?php

namespace Database\Seeders;

use App\Models\Circle;
use App\Models\CircleMember;
use App\Models\Ledger;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(ContentSeeder::class);

        // ── Admin ──
        $admin = User::create([
            'name' => 'Admin User',
            'email' => 'admin@cashflow.com',
            'role' => 'admin',
            'password' => 'password',
            'email_verified_at' => now(),
        ]);
        Wallet::create(['user_id' => $admin->id]);

        // ── Members ──
        $memberData = [
            ['name' => 'Amina Bello',        'email' => 'member1@cashflow.com', 'phone' => '08012345671'],
            ['name' => 'Chukwu Emeka',       'email' => 'member2@cashflow.com', 'phone' => '08012345672'],
            ['name' => 'Fatima Abubakar',    'email' => 'member3@cashflow.com', 'phone' => '08012345673'],
            ['name' => 'Oluwaseun Adeyemi',  'email' => 'member4@cashflow.com', 'phone' => '08012345674'],
            ['name' => 'Ngozi Okonkwo',      'email' => 'member5@cashflow.com', 'phone' => '08012345675'],
        ];

        $members = [];
        foreach ($memberData as $data) {
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'],
                'role' => 'member',
                'password' => 'password',
                'email_verified_at' => now(),
            ]);
            Wallet::create(['user_id' => $user->id, 'available_balance' => 50000.00]);
            $members[] = $user;
        }

        // ── Circle 1: Market Women Cooperative (Monthly, ₦10,000, 5 members, 1 cycle completed) ──
        $circle1 = Circle::create([
            'name' => 'Market Women Cooperative',
            'description' => 'Monthly savings circle for market traders. Each member contributes ₦10,000 per cycle and takes turns receiving the full pool.',
            'contribution_amount' => 10000.00,
            'max_members' => 5,
            'cycle_frequency' => 'monthly',
            'status' => Circle::STATUS_ACTIVE,
            'current_cycle' => 2,
            'current_payout_member_id' => $members[4]->id,
            'created_by' => $admin->id,
            'start_date' => now()->subMonth()->toDateString(),
            'end_date' => now()->addMonths(4)->toDateString(),
            'next_cycle_due_at' => now()->addMonth(),
        ]);

        foreach ($members as $i => $member) {
            CircleMember::create([
                'circle_id' => $circle1->id,
                'user_id' => $member->id,
                'slots_count' => 1,
                'payout_order' => $i + 1,
                'status' => CircleMember::STATUS_ACTIVE,
                'joined_at' => now()->subMonth(),
            ]);
        }

        // Cycle 1: All 5 contributed ₦10,000 each (locked in escrow)
        foreach ($members as $member) {
            $wallet = $member->wallet;
            $balanceBefore = (float) $wallet->available_balance;
            $wallet->lock(10000.00);

            Transaction::create([
                'wallet_id' => $wallet->id,
                'type' => Transaction::TYPE_DEBIT,
                'amount' => 10000.00,
                'balance_before' => $balanceBefore,
                'balance_after' => $balanceBefore - 10000.00,
                'reference' => Transaction::generateReference(),
                'description' => 'Contribution for Circle: Market Women Cooperative - Cycle 1',
            ]);

            Ledger::create([
                'circle_id' => $circle1->id,
                'user_id' => $member->id,
                'type' => Ledger::TYPE_CONTRIBUTION,
                'amount' => 10000.00,
                'cycle_number' => 1,
                'reference' => Ledger::generateReference(),
                'description' => 'Contribution - 1 slot(s)',
            ]);
        }

        // Cycle 1: Ngozi received ₦50,000 payout
        $ngozi = $members[4];
        $ngoziWallet = $ngozi->wallet;
        $ngoziBalanceBefore = (float) $ngoziWallet->available_balance;
        $ngoziWallet->credit(50000.00);

        Transaction::create([
            'wallet_id' => $ngoziWallet->id,
            'type' => Transaction::TYPE_CREDIT,
            'amount' => 50000.00,
            'balance_before' => $ngoziBalanceBefore,
            'balance_after' => $ngoziBalanceBefore + 50000.00,
            'reference' => Transaction::generateReference(),
            'description' => 'Payout from Circle: Market Women Cooperative - Cycle 1',
        ]);

        Ledger::create([
            'circle_id' => $circle1->id,
            'user_id' => $ngozi->id,
            'type' => Ledger::TYPE_PAYOUT,
            'amount' => 50000.00,
            'cycle_number' => 1,
            'reference' => Ledger::generateReference(),
            'description' => 'Payout received - Ngozi Okonkwo',
        ]);

        // Cycle 1: Release locked funds back to available
        foreach ($members as $member) {
            $member->wallet->releaseLocked(10000.00);

            Ledger::create([
                'circle_id' => $circle1->id,
                'user_id' => $member->id,
                'type' => Ledger::TYPE_RELEASE,
                'amount' => 10000.00,
                'cycle_number' => 1,
                'reference' => Ledger::generateReference(),
                'description' => 'Escrow released after payout',
            ]);
        }

        // ── Circle 2: Tech Friends Savings (Biweekly, ₦5,000, 4 members, cycle 1 awaiting contributions) ──
        $circle2 = Circle::create([
            'name' => 'Tech Friends Savings',
            'description' => 'Biweekly savings circle for tech professionals. Quick cycles, fast returns.',
            'contribution_amount' => 5000.00,
            'max_members' => 5,
            'cycle_frequency' => 'biweekly',
            'status' => Circle::STATUS_ACTIVE,
            'current_cycle' => 1,
            'current_payout_member_id' => $members[0]->id,
            'created_by' => $admin->id,
            'start_date' => now()->toDateString(),
            'end_date' => now()->addMonths(4)->toDateString(),
            'next_cycle_due_at' => now()->addDays(5),
        ]);

        for ($i = 0; $i < 4; $i++) {
            CircleMember::create([
                'circle_id' => $circle2->id,
                'user_id' => $members[$i]->id,
                'slots_count' => 1,
                'payout_order' => $i + 1,
                'status' => CircleMember::STATUS_ACTIVE,
                'joined_at' => now(),
            ]);
        }

        // ── Circle 3: Family Support Group (Weekly, ₦2,000, 3 of 5 max, pending) ──
        $circle3 = Circle::create([
            'name' => 'Family Support Group',
            'description' => 'Weekly micro-savings for family support. Low contribution, frequent payouts.',
            'contribution_amount' => 2000.00,
            'max_members' => 5,
            'cycle_frequency' => 'weekly',
            'status' => Circle::STATUS_PENDING,
            'current_cycle' => 0,
            'current_payout_member_id' => null,
            'created_by' => $members[0]->id,
            'start_date' => null,
            'end_date' => null,
            'next_cycle_due_at' => null,
        ]);

        foreach ([$members[0], $members[2], $members[4]] as $i => $member) {
            CircleMember::create([
                'circle_id' => $circle3->id,
                'user_id' => $member->id,
                'slots_count' => 1,
                'payout_order' => $i + 1,
                'status' => CircleMember::STATUS_ACTIVE,
                'joined_at' => now(),
            ]);
        }

        // ── Circle 4: Daily Hustle Pool (Daily, ₦1,000, 3 members, active) ──
        $circle4 = Circle::create([
            'name' => 'Daily Hustle Pool',
            'description' => 'Daily micro-savings for street traders. Contribute ₦1,000 every day, get ₦3,000 payout daily.',
            'contribution_amount' => 1000.00,
            'max_members' => 3,
            'cycle_frequency' => 'daily',
            'status' => Circle::STATUS_ACTIVE,
            'current_cycle' => 1,
            'current_payout_member_id' => $members[0]->id,
            'created_by' => $members[1]->id,
            'start_date' => now()->subDay()->toDateString(),
            'end_date' => now()->addDays(2)->toDateString(),
            'next_cycle_due_at' => now()->addDay(),
        ]);

        foreach ([$members[0], $members[1], $members[2]] as $i => $member) {
            CircleMember::create([
                'circle_id' => $circle4->id,
                'user_id' => $member->id,
                'slots_count' => 1,
                'payout_order' => $i + 1,
                'status' => CircleMember::STATUS_ACTIVE,
                'joined_at' => now()->subDay(),
            ]);
        }

        // ── Circle 5: Quick Save Gang (Every 3 days, ₦3,000, 4 members, active) ──
        $circle5 = Circle::create([
            'name' => 'Quick Save Gang',
            'description' => 'Custom cycle — contribute ₦3,000 every 3 days. Perfect for short-term savings goals.',
            'contribution_amount' => 3000.00,
            'max_members' => 5,
            'cycle_frequency' => 'custom',
            'custom_cycle_days' => 3,
            'status' => Circle::STATUS_ACTIVE,
            'current_cycle' => 1,
            'current_payout_member_id' => $members[0]->id,
            'created_by' => $admin->id,
            'start_date' => now()->toDateString(),
            'end_date' => now()->addMonths(2)->toDateString(),
            'next_cycle_due_at' => now()->addDays(3),
        ]);

        for ($i = 0; $i < 4; $i++) {
            CircleMember::create([
                'circle_id' => $circle5->id,
                'user_id' => $members[$i]->id,
                'slots_count' => 1,
                'payout_order' => $i + 1,
                'status' => CircleMember::STATUS_ACTIVE,
                'joined_at' => now(),
            ]);
        }

        // ── Summary ──
        $this->command->info('');
        $this->command->info('═══════════════════════════════════════════════');
        $this->command->info('  CashFlow Circle - Demo Data Seeded!');
        $this->command->info('═══════════════════════════════════════════════');
        $this->command->info('');
        $this->command->info('  LOGIN CREDENTIALS (all passwords: password)');
        $this->command->info('  ─────────────────────────────────────────────');
        $this->command->info('  Admin:    admin@cashflow.com');
        $this->command->info('  Member 1: member1@cashflow.com  (Amina Bello)');
        $this->command->info('  Member 2: member2@cashflow.com  (Chukwu Emeka)');
        $this->command->info('  Member 3: member3@cashflow.com  (Fatima Abubakar)');
        $this->command->info('  Member 4: member4@cashflow.com  (Oluwaseun Adeyemi)');
        $this->command->info('  Member 5: member5@cashflow.com  (Ngozi Okonkwo)');
        $this->command->info('');
        $this->command->info('  DEMO CIRCLES');
        $this->command->info('  ─────────────────────────────────────────────');
        $this->command->info('  1. Market Women Cooperative (Monthly ₦10k) — ACTIVE, 1 cycle done');
        $this->command->info('  2. Tech Friends Savings (Biweekly ₦5k) — ACTIVE, awaiting contributions');
        $this->command->info('  3. Family Support Group (Weekly ₦2k) — PENDING, 3/5 members');
        $this->command->info('  4. Daily Hustle Pool (Daily ₦1k) — ACTIVE, 3 members');
        $this->command->info('  5. Quick Save Gang (Every 3 days ₦3k) — ACTIVE, 4 members');
        $this->command->info('');
        $this->command->info('═══════════════════════════════════════════════');
    }
}
