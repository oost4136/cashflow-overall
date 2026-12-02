<?php

namespace App\Console\Commands;

use App\Models\Circle;
use App\Services\CircleService;
use Illuminate\Console\Command;

class CheckPendingCircles extends Command
{
    protected $signature = 'circles:check-pending';
    protected $description = 'Auto-activate or expire pending circles based on start_date';

    public function handle(CircleService $circleService): void
    {
        $pendingCircles = Circle::where('status', Circle::STATUS_PENDING)
            ->whereNotNull('start_date')
            ->whereDate('start_date', '<=', now()->toDateString())
            ->get();

        if ($pendingCircles->isEmpty()) {
            $this->info('No pending circles with passed start dates.');
            return;
        }

        $activated = 0;
        $expired = 0;

        foreach ($pendingCircles as $circle) {
            $memberCount = $circle->members()->count();

            try {
                $result = $circleService->autoActivateIfDue($circle);

                if ($result === 'active') {
                    $this->info("Activated: {$circle->name} ({$memberCount} members)");
                    $activated++;
                } elseif ($result === 'expired') {
                    $this->warn("Expired: {$circle->name} ({$memberCount} member(s) — insufficient)");
                    $expired++;
                }
            } catch (\Exception $e) {
                $this->error("Failed to process {$circle->name}: {$e->getMessage()}");
            }
        }

        $this->info("Done. {$activated} activated, {$expired} expired.");
    }
}
