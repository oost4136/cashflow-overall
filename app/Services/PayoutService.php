<?php

namespace App\Services;

use App\Models\Circle;
use App\Models\CirclePayout;
use App\Models\Ledger;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Wallet;
use App\Notifications\PayoutReady;
use Illuminate\Support\Facades\DB;

class PayoutService
{
    private LedgerService $ledgerService;
    private CircleService $circleService;

    public function __construct(LedgerService $ledgerService, CircleService $circleService)
    {
        $this->ledgerService = $ledgerService;
        $this->circleService = $circleService;
    }

    public function processPayout(Circle $circle, ?int $createdBy = null): void
    {
        $payoutMember = $circle->currentPayoutMember;

        if (!$payoutMember) {
            $this->circleService->advanceCycle($circle);

            return;
        }

        $numCycles = $circle->payout_every_n_cycles ?? 1;
        $totalPoolPerCycle = $circle->getTotalContributionPerCycle();
        $totalPool = $totalPoolPerCycle * $numCycles;
        $commissionAmount = $circle->commissionAmountFor($totalPool);
        $payoutAmount = $totalPool - $commissionAmount;

        DB::transaction(function () use ($circle, $payoutMember, $payoutAmount, $commissionAmount, $totalPool, $totalPoolPerCycle, $createdBy) {
            $wallet = $payoutMember->wallet;

            if (!$wallet) {
                $wallet = Wallet::create([
                    'user_id' => $payoutMember->id,
                    'available_balance' => 0,
                    'locked_balance' => 0,
                ]);
            }

            $lastPayoutCycle = (int) (CirclePayout::where('circle_id', $circle->id)
                ->where('status', CirclePayout::STATUS_COMPLETED)
                ->max('cycle_number') ?? 0);

            $activeUserIds = $circle->activeMembers()->pluck('user_id')->all();

            Ledger::where('circle_id', $circle->id)
                ->where('type', Ledger::TYPE_CONTRIBUTION)
                ->whereIn('user_id', $activeUserIds)
                ->whereBetween('cycle_number', [$lastPayoutCycle + 1, $circle->current_cycle])
                ->selectRaw('user_id, SUM(amount) as contributed')
                ->groupBy('user_id')
                ->each(function ($row) {
                    $wallet = Wallet::where('user_id', $row->user_id)->first();
                    $wallet?->consumeLocked((float) $row->contributed);
                });

            $wallet->refresh();
            $balanceBefore = (float) $wallet->available_balance;
            $wallet->credit($payoutAmount);

            Transaction::create([
                'wallet_id' => $wallet->id,
                'type' => Transaction::TYPE_CREDIT,
                'amount' => $payoutAmount,
                'balance_before' => $balanceBefore,
                'balance_after' => $balanceBefore + $payoutAmount,
                'reference' => Transaction::generateReference(),
                'description' => "Payout from Circle: {$circle->name} - Cycle {$circle->current_cycle}",
            ]);

            Ledger::create([
                'circle_id' => $circle->id,
                'user_id' => $payoutMember->id,
                'type' => Ledger::TYPE_PAYOUT,
                'amount' => $payoutAmount,
                'cycle_number' => $circle->current_cycle,
                'reference' => Ledger::generateReference(),
                'description' => "Payout received - {$payoutMember->name}",
            ]);

            if ($commissionAmount > 0) {
                Ledger::create([
                    'circle_id' => $circle->id,
                    'user_id' => null,
                    'type' => Ledger::TYPE_COMMISSION,
                    'amount' => $commissionAmount,
                    'cycle_number' => $circle->current_cycle,
                    'reference' => Ledger::generateReference(),
                    'description' => "Platform commission ({$circle->getCommissionLabel()}) - Cycle {$circle->current_cycle}",
                ]);
            }

            $payoutMember->notify(new PayoutReady($circle, $payoutAmount));

            try {
                app(PushNotificationService::class)->sendToUser(
                    $payoutMember,
                    'Payout Ready! 🎉',
                    '₦' . number_format($payoutAmount) . ' from ' . $circle->name . ' is ready to claim.',
                    '/wallet'
                );
            } catch (\Throwable $e) {
                // Push notification failure should not block payout
            }

            CirclePayout::create([
                'circle_id' => $circle->id,
                'user_id' => $payoutMember->id,
                'cycle_number' => $circle->current_cycle,
                'amount' => $payoutAmount,
                'status' => CirclePayout::STATUS_PENDING,
                'created_by' => $createdBy,
            ]);

            $this->circleService->advanceCycle($circle);
        });
    }

    public function emergencyPayout(Circle $circle, User $admin): void
    {
        if (!$admin->isAdmin()) {
            throw new \Exception('Only admins can perform emergency payout.');
        }

        $this->processPayout($circle, $admin->id);
    }

    public function getNextPayoutDate(Circle $circle): ?string
    {
        if (!$circle->isActive()) {
            return null;
        }

        return $circle->next_cycle_due_at?->format('Y-m-d');
    }

    public function getEstimatedPayoutDate(Circle $circle, \App\Models\CircleMember $member): ?string
    {
        $payoutEveryN = $circle->payout_every_n_cycles ?? 1;
        $memberPayoutCycle = $member->payout_order * $payoutEveryN;

        return $this->getEstimatedDateForCycleNumber($circle, $memberPayoutCycle);
    }

    public function getEstimatedPayoutDateForPosition(Circle $circle, int $payoutOrder): ?string
    {
        $payoutEveryN = $circle->payout_every_n_cycles ?? 1;
        $memberPayoutCycle = $payoutOrder * $payoutEveryN;

        return $this->getEstimatedDateForCycleNumber($circle, $memberPayoutCycle);
    }

    private function getEstimatedDateForCycleNumber(Circle $circle, int $targetCycle): ?string
    {
        if ($circle->isActive()) {
            $currentCycle = $circle->current_cycle;
            $cyclesToWait = max(0, $targetCycle - $currentCycle);

            if ($cyclesToWait === 0) {
                return $circle->next_cycle_due_at?->format('M d, Y');
            }

            $estimatedDate = $circle->next_cycle_due_at?->copy();
            if (!$estimatedDate) {
                return null;
            }

            $interval = $circle->getFrequencyInterval();
            for ($i = 0; $i < $cyclesToWait; $i++) {
                $estimatedDate = $estimatedDate->modify($interval);
            }

            return $estimatedDate->format('M d, Y');
        }

        if (!$circle->start_date) {
            return null;
        }

        $estimatedDate = $circle->start_date->copy();
        $interval = $circle->getFrequencyInterval();
        for ($i = 0; $i < $targetCycle; $i++) {
            $estimatedDate = $estimatedDate->modify($interval);
        }

        return $estimatedDate->format('M d, Y');
    }

    public function getPayoutCalendar(Circle $circle): array
    {
        $calendar = [];
        $modifier = $circle->getFrequencyInterval();
        $date = now();
        $payoutEveryN = $circle->payout_every_n_cycles ?? 1;
        $members = $circle->activeMembers()->orderByDesc('payout_order')->get();
        $totalCycles = $circle->getTotalCycles();
        $payoutAmount = $circle->getPayoutAmountPerAccumulation();

        $payoutSequence = [];
        $currentPosition = (int) $circle->next_payout_position;
        $maxMembers = (int) $circle->max_members;

        $pos = $currentPosition;
        while (count($payoutSequence) < $members->count()) {
            if ($members->where('payout_order', $pos)->first()) {
                $payoutSequence[] = $pos;
            }
            $pos++;
            if ($pos > $maxMembers) $pos = 1;
            if ($pos === $currentPosition) break;
        }

        for ($i = 0; $i < $totalCycles; $i++) {
            $date = $date->copy()->modify($modifier);
            $payoutCycleIndex = (int) ceil(($i + 1) / $payoutEveryN);
            $isPayoutDay = (($i + 1) % $payoutEveryN === 0);
            $memberPosition = $payoutCycleIndex <= count($payoutSequence)
                ? $payoutSequence[$payoutCycleIndex - 1]
                : null;
            $memberName = $memberPosition
                ? 'Position ' . $memberPosition
                : 'TBD';

            $calendar[] = [
                'cycle' => $i + 1,
                'member' => $isPayoutDay ? $memberName : null,
                'date' => $date->format('Y-m-d'),
                'amount' => $isPayoutDay ? $payoutAmount : $circle->getTotalContributionPerCycle(),
                'is_current' => ($i + 1) == $circle->current_cycle,
                'is_payout_day' => $isPayoutDay,
                'accumulation_day' => ($i % $payoutEveryN) + 1,
            ];
        }

        return $calendar;
    }
}
