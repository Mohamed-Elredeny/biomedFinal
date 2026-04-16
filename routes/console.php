<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote')->hourly();

Schedule::command('ppm:create-workorders')->monthlyOn(1, '06:00');
Schedule::command('ppm:check-due')->daily()->at('07:00');
Schedule::command('alerts:send-smart')->daily()->at('07:30');
Schedule::command('performance:calculate')->monthlyOn(1, '06:00');
Schedule::command('ai:analyze-equipment')->weekly();
Schedule::command('workorders:notify-delayed')->hourly();
