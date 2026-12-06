<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('notifications:cleanup')->daily();
Schedule::command('notifications:recover')->everyFiveMinutes();
Schedule::command('notifications:send-school-reminders')->dailyAt('09:00')->timezone('Asia/Jakarta')->withoutOverlapping();
