<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Log;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('metro:send-reminders')
    ->everyMinute()
    ->withoutOverlapping(5);

Schedule::command('calendar:send-reminders')
    ->everyMinute()
    ->withoutOverlapping(5);

Schedule::command('resellers:sync')
    ->dailyAt('02:00')
    ->timezone('Asia/Jakarta')
    ->withoutOverlapping(10);
