<?php

namespace App\Services;

use App\Models\Circle;
use App\Models\CircleMember;
use App\Models\CirclePayout;
use App\Models\Ledger;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Wallet;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CircleService
{
    public function createCircle(array $data, User $creator): Circle
    {
        return DB::transaction(function () use ($data, $creator) {
            $maxMembers = (int) $data['max_members'];

            $circleData = [
                'name' => $data['name'],
                'description' => $data['description'] ?? null,
                'contribution_amount' => $data['contribution_amount'],
                'max_members' => $maxMembers,
                'cycle_frequency' => $data['cycle_frequency'],
                'custom_cycle_days' => $data['custom_cycle_days'] ?? null,
                'payout_every_n_cycles' => (int) ($data['payout_every_n_cycles'] ?? 1),
                'accumulated_cycles' => 0,
                'penalty_type' => $data['penalty_type'] ?? Circle::FEE_TYPE_RATE,
                'penalty_rate' => ($data['penalty_type'] ?? Circle::FEE_TYPE_RATE) === Circle::FEE_TYPE_RATE ? (($data['penalty_rate'] ?? 10) / 100) : 0,
                'penalty_amount' => ($data['penalty_type'] ?? null) === Circle::FEE_TYPE_FLAT ? ($data['penalty_amount'] ?? 0) : 0,
                'commission_type' => $data['commission_type'] ?? Circle::FEE_TYPE_RATE,
                'commission_rate' => ($data['commission_type'] ?? Circle::FEE_TYPE_RATE) === Circle::FEE_TYPE_RATE ? (($data['commission_rate'] ?? 0) / 100) : 0,
                'commission_amount' => ($data['commission_type'] ?? null) === Circle::FEE_TYPE_FLAT ? ($data['commission_amount'] ?? 0) : 0,
                'status' => Circle::STATUS_PENDING,
                'current_cycle' => 0,
                'created_by' => $creator->id,
                'start_date' => $data['start_date'] ?? null,
                'end_date' => null,
            ];

            $circle = Circle::create($circleData);

            if (! empty($data['start_date'])) {
                $startDate = Carbon::parse($data['start_date']);
                $endDate = $startDate->copy();
                $interval = $circle->getFrequencyInterval();
                $totalCycles = $maxMembers * (int) ($data['payout_every_n_cycles'] ?? 1);
                for ($i = 0; $i < $totalCycles; $i++) {
                    $endDate = $endDate->modify($interval);
                }
                $circle->update(['end_date' => $endDate]);
            }

            return $circle;
        });
    }

    public function joinCircle(Circle $circle, User $user, int $slotsCount = 1): CircleMember
    {
        if ($circle->isFull()) {
            throw new \Exception('Circle is already full.');
        }

        if ($circle->isExpired()) {
            throw new \Exception('This circle has expired and is no longer accepting members.');
        }

        if (!in_array($circle->status, [Circle::STATUS_PENDING, Circle::STATUS_ACTIVE])) {
            throw new \Exception('This circle is not accepting new members.');
        }

        $existingMembership = CircleMember::where('circle_id', $circle->id)
            ->where('user_id', $user->id)
            ->first();

        if ($existingMembership) {
            throw new \Exception('You are already a member of this circle.');
        }

        $slotsRemaining = $circle->getSlotsRemaining();
        if ($slotsCount < 1) {
            throw new \Exception('At least 1 slot is required to join.');
        }
        if ($slotsCount > $slotsRemaining) {
            throw new \Exception("Only {$slotsRemaining} slot(s) remain in this circle. You requested {$slotsCount}.");
        }

        return $this->addMember($circle, $user, $slotsCount, CircleMember::GROUP_OPEN);
    }

    public function addMember(Circle $circle, User $user, int $slotsCount = 1, string $groupType = CircleMember::GROUP_OPEN, ?int $payoutOrder = null): CircleMember
    {
        $slotsCount = max(1, (int) $slotsCount);

        $slotsRemaining = $circle->getSlotsRemaining();
        if ($slotsCount > $slotsRemaining) {
            throw new \Exception("Only {$slotsRemaining} slot(s) remain. You requested {$slotsCount}.");
        }

        if ($payoutOrder !== null) {
            $payoutOrder = $this->resolveManualPosition($circle, $payoutOrder, $slotsCount);
        } else {
            $payoutOrder = $this->getNextAvailablePosition($circle, $slotsCount);
        }

        if ($payoutOrder === null) {
            throw new \Exception('Circle is already full.');
        }

        return CircleMember::create([
            'circle_id' => $circle->id,
            'user_id' => $user->id,
            'slots_count' => $slotsCount,
            'group_type' => $groupType,
            'payout_order' => $payoutOrder,
            'status' => CircleMember::STATUS_ACTIVE,
            'joined_at' => now(),
        ]);
    }

    public function getNextAvailablePosition(Circle $circle, int $slots = 1): ?int
    {
        $slots = max(1, (int) $slots);
        $occupied = [];

        foreach ($circle->activeMembers()->get() as $member) {
            for ($p = $member->payout_order; $p < $member->payout_order + $member->slots_count; $p++) {
                $occupied[$p] = true;
            }
        }

        for ($start = $circle->max_members; $start >= 1; $start--) {
            $free = true;
            for ($p = $start; $p < $start + $slots; $p++) {
                if ($p > $circle->max_members || isset($occupied[$p])) {
                    $free = false;
                    break;
                }
            }
            if ($free) {
                return $start;
            }
        }

        return null;
    }

    public function recalculatePayoutOrders(Circle $circle): void
    {
        $activeMembers = $circle->activeMembers()->orderBy('payout_order')->get();
        $order = 1;
        foreach ($activeMembers as $member) {
            if ($member->payout_order !== $order) {
                $member->update(['payout_order' => $order]);
            }
            $order += max(1, (int) $member->slots_count);
        }
    }

    public function assignPayoutPosition(Circle $circle, CircleMember $member, int $position): CircleMember
    {
        if ($member->circle_id !== $circle->id || $member->status !== CircleMember::STATUS_ACTIVE) {
            throw new \Exception('Member is not active in this circle.');
        }

        $position = (int) $position;
        $slots = max(1, (int) $member->slots_count);
        $maxMembers = (int) $circle->max_members;

        if ($position < 1 || $position + $slots - 1 > $maxMembers) {
            throw new \Exception("Position must be between 1 and ".($maxMembers - $slots + 1)." for a member with {$slots} slot(s).");
        }

        $this->guardPositionChange($circle, $member);

        $occupant = $this->getMemberAtPosition($circle, $position);

        if ($occupant && $occupant->id === $member->id) {
            return $member;
        }

        if ($occupant) {
            $this->guardPositionChange($circle, $occupant);

            if ((int) $occupant->slots_count !== $slots) {
                throw new \Exception('Cannot swap members with different slot counts. Remove and re-add one of them instead.');
            }

            $oldOrder = $member->payout_order;
            $member->update(['payout_order' => $occupant->payout_order]);
            $occupant->update(['payout_order' => $oldOrder]);

            return $member;
        }

        $occupied = $this->getOccupiedMap($circle, $member);
        for ($p = $position; $p < $position + $slots; $p++) {
            if (isset($occupied[$p])) {
                throw new \Exception("Position {$p} overlaps another member's range.");
            }
        }

        $member->update(['payout_order' => $position]);

        return $member;
    }

    private function guardPositionChange(Circle $circle, CircleMember $member): void
    {
        if ($circle->status !== Circle::STATUS_ACTIVE) {
            return;
        }

        if ($member->user_id === $circle->current_payout_member_id) {
            throw new \Exception('Cannot change the position of the current payout member while the circle is active.');
        }

        $hasCollected = CirclePayout::where('circle_id', $circle->id)
            ->where('user_id', $member->user_id)
            ->exists();

        if ($hasCollected) {
            throw new \Exception("{$member->user->name} has already collected a payout in this circle. Their position can no longer change.");
        }
    }

    private function getMemberAtPosition(Circle $circle, int $position): ?CircleMember
    {
        return $circle->activeMembers()
            ->get()
            ->first(function (CircleMember $m) use ($position) {
                return $position >= (int) $m->payout_order
                    && $position < (int) $m->payout_order + max(1, (int) $m->slots_count);
            });
    }

    private function getOccupiedMap(Circle $circle, ?CircleMember $exclude = null): array
    {
        $occupied = [];

        foreach ($circle->activeMembers()->get() as $m) {
            if ($exclude && $m->id === $exclude->id) {
                continue;
            }
            for ($p = (int) $m->payout_order; $p < (int) $m->payout_order + max(1, (int) $m->slots_count); $p++) {
                $occupied[$p] = true;
            }
        }

        return $occupied;
    }

    private function resolveManualPosition(Circle $circle, int $position, int $slotsCount): ?int
    {
        $maxMembers = (int) $circle->max_members;

        if ($position < 1 || $position + $slotsCount - 1 > $maxMembers) {
            throw new \Exception("Position must be between 1 and ".($maxMembers - $slotsCount + 1).".");
        }

        $occupied = $this->getOccupiedMap($circle);
        for ($p = $position; $p < $position + $slotsCount; $p++) {
            if (isset($occupied[$p])) {
                throw new \Exception("Position {$p} is already taken. Choose an empty position.");
            }
        }

        return $position;
    }

    public function activateCircle(Circle $circle): void
    {
        if ($circle->activeMembers()->count() < 1) {
            throw new \Exception('Need at least 1 member to activate circle.');
        }

        $nextDue = $circle->start_date
            ? $circle->start_date->copy()->startOfDay()
            : now();

        if ($circle->isExpired()) {
            $circle->update([
                'status' => Circle::STATUS_ACTIVE,
                'current_cycle' => 1,
                'next_cycle_due_at' => $nextDue,
                'next_payout_position' => 1,
            ]);
            $this->assignFirstPayoutMember($circle);

            return;
        }

        $circle->update([
            'status' => Circle::STATUS_ACTIVE,
            'current_cycle' => 1,
            'next_cycle_due_at' => $nextDue,
            'next_payout_position' => 1,
        ]);

        $this->assignFirstPayoutMember($circle);
    }

    public function autoActivateIfDue(Circle $circle): ?string
    {
        if ($circle->status !== Circle::STATUS_PENDING || ! $circle->start_date) {
            return null;
        }

        if ($circle->start_date->toDateString() > now()->toDateString()) {
            return null;
        }

        if ($circle->activeMembers()->count() >= 1) {
            $this->activateCircle($circle);
            return 'active';
        }

        $circle->update(['status' => Circle::STATUS_EXPIRED]);

        return 'expired';
    }

    public function pauseCircle(Circle $circle): void
    {
        $circle->update(['status' => Circle::STATUS_PAUSED]);
    }

    public function resumeCircle(Circle $circle): void
    {
        $circle->update(['status' => Circle::STATUS_ACTIVE]);
    }

    public function advanceCycle(Circle $circle): void
    {
        $payoutEveryN = $circle->payout_every_n_cycles ?? 1;
        $nextCycle = $circle->current_cycle + 1;
        $totalCycles = $circle->getTotalCycles();

        if ($nextCycle > $totalCycles) {
            $this->releaseAllLockedFundsOnCompletion($circle);
            $circle->update(['status' => Circle::STATUS_COMPLETED]);
            return;
        }

        $newAccumulated = ($circle->accumulated_cycles ?? 0) + 1;

        $updateData = [
            'current_cycle' => $nextCycle,
            'next_cycle_due_at' => now()->modify($circle->getFrequencyInterval()),
        ];

        if ($newAccumulated >= $payoutEveryN) {
            $nextPosition = $this->findNextPayoutPosition($circle);
            $nextMember = $circle->activeMembers()->where('payout_order', $nextPosition)->first();
            $updateData['current_payout_member_id'] = $nextMember?->user_id;
            $updateData['next_payout_position'] = $nextPosition;
            $updateData['accumulated_cycles'] = 0;
        } else {
            $updateData['accumulated_cycles'] = $newAccumulated;
        }

        $circle->update($updateData);
    }

    public function findNextPayoutPosition(Circle $circle): int
    {
        $currentPosition = (int) $circle->next_payout_position;
        $maxMembers = (int) $circle->max_members;

        $nextPosition = $currentPosition + 1;

        while ($nextPosition <= $maxMembers) {
            $member = $circle->activeMembers()->where('payout_order', $nextPosition)->first();
            if ($member) {
                return $nextPosition;
            }
            $nextPosition++;
        }

        $nextPosition = 1;
        while ($nextPosition < $currentPosition) {
            $member = $circle->activeMembers()->where('payout_order', $nextPosition)->first();
            if ($member) {
                return $nextPosition;
            }
            $nextPosition++;
        }

        return $currentPosition;
    }

    public function releaseAllLockedFundsOnCompletion(Circle $circle): void
    {
        $activeMembers = $circle->activeMembers()->get();

        foreach ($activeMembers as $member) {
            $lockedBalance = (float) ($member->user->wallet->locked_balance ?? 0);

            if ($lockedBalance > 0) {
                Ledger::create([
                    'circle_id' => $circle->id,
                    'user_id' => $member->user_id,
                    'type' => Ledger::TYPE_RELEASE,
                    'amount' => $lockedBalance,
                    'cycle_number' => $circle->current_cycle,
                    'reference' => Ledger::generateReference(),
                    'description' => 'All locked funds released — circle completed',
                ]);

                $member->user->wallet->releaseLocked($lockedBalance);
            }
        }
    }

    private function assignFirstPayoutMember(Circle $circle): void
    {
        $firstMember = $circle->activeMembers()->orderBy('payout_order')->first();

        if ($firstMember) {
            $circle->update([
                'current_payout_member_id' => $firstMember->user_id,
                'next_payout_position' => $firstMember->payout_order,
            ]);
        }
    }

    public function getAvailableCircles(User $user)
    {
        return Circle::whereIn('status', [Circle::STATUS_PENDING, Circle::STATUS_ACTIVE])
            ->whereDoesntHave('members', function ($query) use ($user) {
                $query->where('user_id', $user->id);
            })
            ->withCount('activeMembers')
            ->withSum('activeMembers as active_slots_sum', 'slots_count')
            ->get();
    }

    public function getMyCircles(User $user)
    {
        return Circle::where('status', '!=', Circle::STATUS_EXPIRED)
            ->whereHas('members', function ($query) use ($user) {
                $query->where('user_id', $user->id);
            })
            ->withCount('activeMembers')
            ->withSum('activeMembers as active_slots_sum', 'slots_count')
            ->get();
    }

    public function payContribution(Circle $circle, User $user): Ledger
    {
        $membership = CircleMember::where('circle_id', $circle->id)
            ->where('user_id', $user->id)
            ->whereIn('status', [CircleMember::STATUS_ACTIVE, CircleMember::STATUS_DEFAULTED])
            ->first();

        if (! $membership) {
            throw ValidationException::withMessages([
                'circle' => 'You are not an active member of this circle.',
            ]);
        }

        if (! $circle->isActive()) {
            throw ValidationException::withMessages([
                'circle' => 'This circle is not active.',
            ]);
        }

        $wallet = $user->wallet;

        if (! $wallet) {
            throw ValidationException::withMessages([
                'wallet' => 'No wallet found. Please contact support.',
            ]);
        }

        $contributionAmount = round($membership->slots_count * (float) $circle->contribution_amount, 2);

        return DB::transaction(function () use ($circle, $user, $membership, $wallet, $contributionAmount) {
            $alreadyPaid = Ledger::where('circle_id', $circle->id)
                ->where('user_id', $user->id)
                ->where('type', Ledger::TYPE_CONTRIBUTION)
                ->where('cycle_number', $circle->current_cycle)
                ->exists();

            if ($alreadyPaid) {
                throw ValidationException::withMessages([
                    'circle' => 'You have already paid for this cycle.',
                ]);
            }

            $wallet = Wallet::whereKey($wallet->id)->lockForUpdate()->firstOrFail();

            if (! $wallet->hasEnoughFunds($contributionAmount)) {
                throw ValidationException::withMessages([
                    'wallet' => 'You do not have enough money in your wallet. You need ₦'.number_format($contributionAmount, 2).'. Add money first.',
                ]);
            }

            $balanceBefore = (float) $wallet->available_balance;
            $wallet->lock($contributionAmount);

            Transaction::create([
                'wallet_id' => $wallet->id,
                'type' => Transaction::TYPE_DEBIT,
                'amount' => $contributionAmount,
                'balance_before' => $balanceBefore,
                'balance_after' => $balanceBefore - $contributionAmount,
                'reference' => Transaction::generateReference(),
                'description' => "Payment for Circle: {$circle->name} - Round {$circle->current_cycle}",
            ]);

            $ledger = Ledger::create([
                'circle_id' => $circle->id,
                'user_id' => $user->id,
                'type' => Ledger::TYPE_CONTRIBUTION,
                'amount' => $contributionAmount,
                'cycle_number' => $circle->current_cycle,
                'reference' => Ledger::generateReference(),
                'description' => "Payment - {$membership->slots_count} share(s)",
                'method' => Ledger::METHOD_WALLET,
            ]);

            if ($membership->status !== CircleMember::STATUS_ACTIVE || (int) $membership->defaults_count > 0) {
                $membership->update([
                    'status' => CircleMember::STATUS_ACTIVE,
                    'defaults_count' => 0,
                ]);
            }

            return $ledger;
        });
    }
}
