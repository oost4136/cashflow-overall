<?php

namespace App\Console\Commands;

use App\Models\Circle;
use App\Services\DeductionEngine;
use App\Services\PayoutService;
use App\Services\CircleService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class ProcessCircleCycle extends Command
{
    protected $signature = 'process:circles';
    protected $description = 'Process deductions and payouts for all active circles';

    public function handle(
        DeductionEngine $deductionEngine,
        PayoutService $payoutService,
        CircleService $circleService
    ): void {
        $circles = Circle::where('status', Circle::STATUS_ACTIVE)
            ->whereNotNull('next_cycle_due_at')
            ->where('next_cycle_due_at', '<=', now())
            ->get();

        if ($circles->isEmpty()) {
            $this->info('No active circles to process.');
            return;
        }

        foreach ($circles as $circle) {
            $this->info("Processing circle: {$circle->name} (Cycle {$circle->current_cycle})");

            $results = $deductionEngine->processAllDeductions($circle);

            $successCount = count($results['success']);
            $failedCount = count($results['failed']);

            $this->info("  Deductions: {$successCount} succeeded, {$failedCount} failed");

            if ($failedCount > 0) {
                foreach ($results['failed'] as $userId) {
                    $member = $circle->members()->where('user_id', $userId)->first();
                    if ($member) {
                        $deductionEngine->applyPenalty($circle, $member);
                        $this->warn("  Penalty applied to user {$userId}");
                    }
                }
            }

            if ($successCount > 0) {
                $payoutEveryN = $circle->payout_every_n_cycles ?? 1;
                $isPayoutCycle = (($circle->accumulated_cycles ?? 0) + 1) >= $payoutEveryN;

                if ($isPayoutCycle) {
                    try {
                        $payoutService->processPayout($circle);
                        $this->info("  Payout processed for cycle {$circle->current_cycle}");
                    } catch (\Exception $e) {
                        $this->error("  Payout failed: {$e->getMessage()}");
                        Log::error('Payout failed', [
                            'circle_id' => $circle->id,
                            'error' => $e->getMessage(),
                        ]);
                    }
                } else {
                    $circleService->advanceCycle($circle);
                    $this->info("  Accumulating cycle {$circle->current_cycle} ({$circle->fresh()->accumulated_cycles}/{$payoutEveryN})");
                }
            } else {
                $circleService->advanceCycle($circle);
                $this->info("  No successful deductions — advancing cycle {$circle->current_cycle}");
            }
        }

        $this->info('Circle processing complete.');
    }
}
