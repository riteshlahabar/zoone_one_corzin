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
 * Daily item view totals older than the 30 days the home page's popular
 * products read. Same quiet window; the timing does not matter.
 */
Schedule::command('item-views:prune')
    ->dailyAt('02:50')
    ->timezone('Asia/Kolkata')
    ->withoutOverlapping();

/*
 * Import error files (seller catalog import) older than a day. No existing
 * prune handles files, so this is its own; same quiet window, once a day.
 */
Schedule::command('import-errors:prune')
    ->dailyAt('02:55')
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

/*
 * Answer 7: online orders and bookings unpaid for 30 minutes are cancelled.
 * Razorpay is asked first, so a captured payment is recorded, never cancelled.
 */
Schedule::command('payments:cancel-unpaid')
    ->everyFiveMinutes()
    ->withoutOverlapping();

/*
 * A paid table booking the restaurant never answered before its time is
 * refunded, as a rejected one is. Idempotent.
 */
Schedule::command('table-bookings:refund-expired')
    ->everyFiveMinutes()
    ->withoutOverlapping();

/*
 * Lodging bookings: a paid request the lodge never answered by the end of its
 * check-in date is refunded, and a stay that is over is credited to the
 * lodge's wallet. Idempotent.
 */
Schedule::command('lodging-bookings:settle')
    ->everyFiveMinutes()
    ->withoutOverlapping();

/*
 * Requirements 6.9, 6.13–6.16: simulated renewals, the 7-day reminder and the
 * grace-period unpublish. Hourly so a store goes offline close to the end of
 * its grace period; each step is idempotent.
 */
Schedule::command('subscriptions:housekeeping')
    ->hourly()
    ->withoutOverlapping();

/*
 * Requirements 9.7–9.8: weekly settlements per store, minimum ₹500. Builds
 * the statements only; paying them stays an admin action (no money moves
 * without approval).
 */
Schedule::command('payouts:weekly')
    ->weeklyOn(1, '06:17')
    ->withoutOverlapping();

/*
 * The WhatsApp outbox backup. Messages go out the moment they are queued;
 * this sends whatever that missed (engine down, a retry come due), every 10
 * seconds. The one-per-minute cron's schedule:run stays alive for the rest of
 * its minute to run these ticks; the tasks above still run once, at their own
 * times. Ticks run one after another in that process, rows are claimed before
 * sending, and withoutOverlapping() keeps the next minute's process out while
 * a slow run finishes. The lock expires after 1 minute, so a run the host
 * kills cannot hold up the backup for long.
 */
Schedule::command('whatsapp:send')
    ->everyTenSeconds()
    ->withoutOverlapping(1);

/*
 * Nothing here uses schedule:pause or schedule:interrupt. Without this, the
 * 10-second loop above asks the database cache for those two signals about
 * ten times a second, all day.
 */
Schedule::withoutInterruptionPolling();
