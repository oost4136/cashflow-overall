<?php

namespace App\Services;

use App\Models\Circle;
use App\Models\CircleMember;
use App\Models\Ledger;
use App\Models\Transaction;
use App\Models\Wallet;
use App\Notifications\PenaltyApplied;
use Illuminate\Support\Facades\DB;
use App\Services\CircleService;

class DeductionEngine
{
    public function processDeduction(Circle $circle, CircleMember $member): bool
    {
        $wallet = $member->user->wallet;
        $contributionAmount = $member->slots_count * (float) $circle->contribution_amount;

        $alreadyPaid = Ledger::where('circle_id', $circle->id)
            ->where('user_id', $member->user_id)
            ->where('type', Ledger::TYPE_CONTRIBUTION)
            ->where('cycle_number', $circle->current_cycle)
            ->exists();

        if ($alreadyPaid) {
            return true;
        }

        if (!$wallet || !$wallet->hasEnoughFunds($contributionAmount)) {
            $this->markAsDefaulted($circle, $member);
            return false;
        }

        return DB::transaction(function () use ($circle, $member, $wallet, $contributionAmount) {
            $balanceBefore = (float) $wallet->available_balance;

            $wallet->lock($contributionAmount);

            Transaction::create([
                'wallet_id' => $wallet->id,
                'type' => Transaction::TYPE_DEBIT,
                'amount' => $contributionAmount,
                'balance_before' => $balanceBefore,
                'balance_after' => $balanceBefore - $contributionAmount,
                'reference' => Transaction::generateReference(),
                'description' => "Contribution for Circle: {$circle->name} - Cycle {$circle->current_cycle}",
            ]);

            Ledger::create([
                'circle_id' => $circle->id,
                'user_id' => $member->user_id,
                'type' => Ledger::TYPE_CONTRIBUTION,
                'amount' => $contributionAmount,
                'cycle_number' => $circle->current_cycle,
                'reference' => Ledger::generateReference(),
                'description' => "Contribution - {$member->slots_count} slot(s)",
                'method' => Ledger::METHOD_AUTO,
            ]);

            if ($member->status !== CircleMember::STATUS_ACTIVE || (int) $member->defaults_count > 0) {
                $member->update([
                    'status' => CircleMember::STATUS_ACTIVE,
                    'defaults_count' => 0,
                ]);
            }

            return true;
        });
    }

    public function processAllDeductions(Circle $circle): array
    {
        $results = ['success' => [], 'failed' => []];

        $members = $circle->deductionMembers()->get();

        foreach ($members as $member) {
            $success = $this->processDeduction($circle, $member);

            if ($success) {
                $results['success'][] = $member->user_id;
            } else {
                $results['failed'][] = $member->user_id;
            }
        }

        return $results;
    }

    public function applyPenalty(Circle $circle, CircleMember $member): void
    {
        $penaltyAmount = $circle->penaltyAmountFor((float) $circle->contribution_amount);

        if ($penaltyAmount <= 0) {
            return;
        }

        $wallet = $member->user->wallet;

        if ($wallet && $wallet->hasEnoughFunds($penaltyAmount)) {
            $balanceBefore = (float) $wallet->available_balance;
            $wallet->debit($penaltyAmount);

            Transaction::create([
                'wallet_id' => $wallet->id,
                'type' => Transaction::TYPE_DEBIT,
                'amount' => $penaltyAmount,
                'balance_before' => $balanceBefore,
                'balance_after' => $balanceBefore - $penaltyAmount,
                'reference' => Transaction::generateReference(),
                'description' => "Penalty for default in Circle: {$circle->name}",
            ]);

            Ledger::create([
                'circle_id' => $circle->id,
                'user_id' => $member->user_id,
                'type' => Ledger::TYPE_PENALTY,
                'amount' => $penaltyAmount,
                'cycle_number' => $circle->current_cycle,
                'reference' => Ledger::generateReference(),
                'description' => 'Late/missed contribution penalty',
                'method' => Ledger::METHOD_AUTO,
            ]);

            $member->user->notify(new PenaltyApplied($circle, $penaltyAmount));
        }
    }

    private function markAsDefaulted(Circle $circle, CircleMember $member): void
    {
        $newCount = (int) ($member->defaults_count ?? 0) + 1;

        if ($newCount >= 3) {
            $member->update([
                'status' => CircleMember::STATUS_INACTIVE,
                'defaults_count' => $newCount,
            ]);

            (new CircleService())->recalculatePayoutOrders($circle);
        } else {
            $member->update([
                'status' => CircleMember::STATUS_DEFAULTED,
                'defaults_count' => $newCount,
            ]);
        }
    }
}
