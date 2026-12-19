<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Automatically release unpaid reservations after their 12-hour deadline.
Schedule::command('bookings:expire-unpaid')
    ->everyMinute()
    ->withoutOverlapping();
