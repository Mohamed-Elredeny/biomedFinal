<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote')->hourly();

// Start the monthly PPM cycle on day 1 at 06:00. The command is idempotent
// (one PpmCycle per year+month, one PpmCycleItem per cycle+equipment), so
// we also run it daily as a safety net — if cron misses day 1 the cycle
// will still get created (and engineers notified) the next morning.
Schedule::command('ppm:start-cycle')->dailyAt('06:00');
Schedule::command('ppm:check-due')->daily()->at('07:00');
Schedule::command('ppm:remind-pending')->monthlyOn(20, '08:00');
Schedule::command('alerts:send-smart')->daily()->at('07:30');
Schedule::command('performance:calculate')->monthlyOn(1, '06:00');
Schedule::command('ai:analyze-equipment')->weekly();
Schedule::command('workorders:notify-delayed')->hourly();
Schedule::command('workorders:auto-close-finished')->dailyAt('06:30');
