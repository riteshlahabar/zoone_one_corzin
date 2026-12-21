<?php

declare(strict_types=1);

namespace App\Actions\TableBooking\Concerns;

use App\Exceptions\TableBookingRefusedException;
use App\Models\DiningTable;
use App\TableBooking\TableCalendar;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Finds the table for a start time. Call inside a transaction, before any
 * other read: the lock on the store's row is what keeps two customers from
 * getting the same table at the same moment.
 */
trait ClaimsATable
{
    private function lockStore(int $sellerId): void
    {
        DB::table('sellers')->where('id', $sellerId)->lockForUpdate()->first();
    }

    private function claimTable(TableCalendar $calendar, int $sellerId, CarbonImmutable $startsAt, int $guests, ?int $ignoreBookingId = null): DiningTable
    {
        $day = $calendar->on($sellerId, $startsAt, $guests, $ignoreBookingId);

        if ($day->notice !== null) {
            throw new TableBookingRefusedException($day->notice, $day->field);
        }

        $slot = $day->times[$startsAt->format('H:i')] ?? null;

        if ($slot === null || ! $slot['start']->equalTo($startsAt)) {
            throw new TableBookingRefusedException('That time is not free any more. Please choose another time.', 'time');
        }

        return $slot['table'];
    }
}
