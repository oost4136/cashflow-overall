<?php

namespace App\Services;

use App\Models\Circle;
use App\Models\Ledger;
use App\Models\User;

class LedgerService
{
    public function getCircleLedger(Circle $circle, ?int $cycleNumber = null)
    {
        $query = Ledger::where('circle_id', $circle->id);

        if ($cycleNumber !== null) {
            $query->where('cycle_number', $cycleNumber);
        }

        return $query->orderByDesc('created_at')->get();
    }

    public function getUserCircleLedger(Circle $circle, User $user)
    {
        return Ledger::where('circle_id', $circle->id)
            ->where('user_id', $user->id)
            ->orderByDesc('created_at')
            ->get();
    }

    public function getUserContributions(User $user)
    {
        return Ledger::where('user_id', $user->id)
            ->where('type', Ledger::TYPE_CONTRIBUTION)
            ->with('circle')
            ->orderByDesc('created_at')
            ->get();
    }

    public function getUserPayouts(User $user)
    {
        return Ledger::where('user_id', $user->id)
            ->where('type', Ledger::TYPE_PAYOUT)
            ->with('circle')
            ->orderByDesc('created_at')
            ->get();
    }

    public function getCycleSummary(Circle $circle, int $cycleNumber): array
    {
        $contributions = Ledger::where('circle_id', $circle->id)
            ->where('cycle_number', $cycleNumber)
            ->where('type', Ledger::TYPE_CONTRIBUTION)
            ->sum('amount');

        $payouts = Ledger::where('circle_id', $circle->id)
            ->where('cycle_number', $cycleNumber)
            ->where('type', Ledger::TYPE_PAYOUT)
            ->sum('amount');

        $penalties = Ledger::where('circle_id', $circle->id)
            ->where('cycle_number', $cycleNumber)
            ->where('type', Ledger::TYPE_PENALTY)
            ->sum('amount');

        return [
            'total_contributions' => (float) $contributions,
            'total_payouts' => (float) $payouts,
            'total_penalties' => (float) $penalties,
            'net' => (float) $contributions - (float) $payouts + (float) $penalties,
        ];
    }

    public function getTotalContributedByUser(User $user, Circle $circle): float
    {
        return (float) Ledger::where('user_id', $user->id)
            ->where('circle_id', $circle->id)
            ->where('type', Ledger::TYPE_CONTRIBUTION)
            ->sum('amount');
    }

    public function getTotalPaidToUser(User $user, Circle $circle): float
    {
        return (float) Ledger::where('user_id', $user->id)
            ->where('circle_id', $circle->id)
            ->where('type', Ledger::TYPE_PAYOUT)
            ->sum('amount');
    }
}
