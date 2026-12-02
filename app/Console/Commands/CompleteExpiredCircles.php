<?php

namespace App\Console\Commands;

use App\Models\Circle;
use Illuminate\Console\Command;

class CompleteExpiredCircles extends Command
{
    protected $signature = 'circles:complete-expired';
    protected $description = 'Auto-complete active circles past their end_date';

    public function handle(): void
    {
        $expiredCircles = Circle::where('status', Circle::STATUS_ACTIVE)
            ->whereNotNull('end_date')
            ->whereDate('end_date', '<=', now()->toDateString())
            ->get();

        if ($expiredCircles->isEmpty()) {
            $this->info('No expired circles to complete.');
            return;
        }

        $completed = 0;

        foreach ($expiredCircles as $circle) {
            $circle->update(['status' => Circle::STATUS_COMPLETED]);
            $this->info("Completed: {$circle->name} (end_date: {$circle->end_date->format('Y-m-d')})");
            $completed++;
        }

        $this->info("Done. {$completed} circle(s) completed.");
    }
}
