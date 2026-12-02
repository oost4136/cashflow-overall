<?php

use Illuminate\Support\Facades\Schedule;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Schedule::command('process:circles')->everyMinute();
Schedule::command('notifications:reminders')->daily();
Schedule::command('circles:check-pending')->everyMinute();
Schedule::command('circles:complete-expired')->daily();

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');
