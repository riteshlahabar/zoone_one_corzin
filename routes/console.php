<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
 * The inactivity sweep. Nightly and off-peak, in IST, because it changes what
 * a storefront lists: no seller should find their store deactivated in the
 * middle of a trading day.
 *
 * withoutOverlapping() matters on shared hosting, where the 1-minute cron
 * driving the scheduler can still be running the previous night's sweep.
 */
Schedule::command('sellers:deactivate-inactive')
    ->dailyAt('02:30')
    ->timezone('Asia/Kolkata')
    ->withoutOverlapping();

/*
 * Expired sign-in codes. Nothing depends on the timing — a code is dead ten
 * minutes after it was asked for, whether or not the row is still there — so
 * this runs in the same quiet window rather than competing for the shared
 * host's attention during the day.
 */
Schedule::command('otp:prune')
    ->dailyAt('02:45')
    ->timezone('Asia/Kolkata')
    ->withoutOverlapping();

/*
 * Held online earnings become available once their return window closes.
 * Every five minutes so a seller sees the money soon after the release time
 * shown on the wallet; one indexed query that usually finds nothing.
 * Idempotent, so overlap or a double cron fire is harmless.
 */
Schedule::command('wallet:release-holds')
    ->everyFiveMinutes()
    ->withoutOverlapping();
