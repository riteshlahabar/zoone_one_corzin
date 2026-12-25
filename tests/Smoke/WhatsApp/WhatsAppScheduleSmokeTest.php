<?php

declare(strict_types=1);

namespace Tests\Smoke\WhatsApp;

use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * The scheduler as the one-per-minute cron drives it: whatsapp:send repeats
 * every 10 seconds inside that minute without overlapping, every other task
 * keeps its own once-only time, and the lock works on the database cache.
 *
 *   php artisan test --filter=WhatsAppScheduleSmokeTest
 */
final class WhatsAppScheduleSmokeTest extends TestCase
{
    use RefreshDatabase;

    public function test_whatsapp_send_repeats_every_ten_seconds_without_overlapping(): void
    {
        $event = $this->event('whatsapp:send');

        $this->assertTrue($event->isRepeatable());
        $this->assertSame(10, $event->repeatSeconds);
        $this->assertSame('* * * * *', $event->expression, 'due every minute, then repeated inside it');
        $this->assertTrue($event->withoutOverlapping);
        $this->assertSame(1, $event->expiresAt, 'a killed run frees the lock within a minute');
    }

    public function test_the_other_tasks_keep_their_own_times_and_run_once(): void
    {
        $expected = [
            'sellers:deactivate-inactive' => '30 2 * * *',
            'otp:prune' => '45 2 * * *',
            'item-views:prune' => '50 2 * * *',
            'import-errors:prune' => '55 2 * * *',
            'wallet:release-holds' => '*/5 * * * *',
            'payments:cancel-unpaid' => '*/5 * * * *',
            'table-bookings:refund-expired' => '*/5 * * * *',
            'lodging-bookings:settle' => '*/5 * * * *',
            'subscriptions:housekeeping' => '0 * * * *',
            'payouts:weekly' => '17 6 * * 1',
        ];

        foreach ($expected as $command => $expression) {
            $event = $this->event($command);

            $this->assertSame($expression, $event->expression, $command);
            $this->assertSame('Asia/Kolkata', $event->timezone, $command);
            $this->assertFalse($event->isRepeatable(), "$command must not repeat every 10 seconds");
            $this->assertTrue($event->withoutOverlapping, $command);
        }

        $this->assertCount(count($expected) + 1, $this->schedule()->events(), 'no task added or lost');
    }

    public function test_the_loop_does_not_poll_the_cache_for_pause_or_interrupt(): void
    {
        $this->schedule();

        $this->assertFalse(Schedule::$pausable);
        $this->assertFalse(Schedule::$interruptible);
    }

    public function test_the_overlap_lock_works_on_the_database_cache_and_lasts_one_minute(): void
    {
        config(['cache.default' => 'database']);
        $event = $this->event('whatsapp:send');

        $this->assertTrue($event->mutex->create($event), 'first run takes the lock');
        $this->assertFalse($event->mutex->create($event), 'a second run is kept out');
        $this->assertTrue($event->mutex->exists($event));

        $expiresIn = (int) DB::table('cache_locks')->value('expiration') - time();
        $this->assertGreaterThan(50, $expiresIn);
        $this->assertLessThanOrEqual(60, $expiresIn);

        $event->mutex->forget($event);
        $this->assertFalse($event->mutex->exists($event), 'a finished run frees it at once');
    }

    private function schedule(): Schedule
    {
        return $this->app->make(Schedule::class);
    }

    private function event(string $command): Event
    {
        $found = array_values(array_filter(
            $this->schedule()->events(),
            fn (Event $event): bool => str_ends_with((string) $event->command, ' '.$command),
        ));

        $this->assertCount(1, $found, "$command is scheduled once");

        return $found[0];
    }
}
