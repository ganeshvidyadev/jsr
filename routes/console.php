<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Schedule::command('flights:deliver-emails')->everyMinute()->withoutOverlapping();
Schedule::command('flights:send-reminders')->everyTenMinutes()->withoutOverlapping();
Schedule::command('communications:sync-inbox')->everyFiveMinutes()->withoutOverlapping();
Schedule::command('queue:work --stop-when-empty --tries=3 --max-time=50')->everyMinute()->withoutOverlapping();

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');
