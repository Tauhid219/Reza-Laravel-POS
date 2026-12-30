<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Needs `php artisan schedule:run` every minute (cron or Windows Task Scheduler)
Illuminate\Support\Facades\Schedule::command('pos:backup')->dailyAt('23:30');
