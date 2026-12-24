<?php

declare(strict_types=1);

namespace App\Actions\TableBooking\Concerns;

use App\Exceptions\TableBookingRefusedException;
use App\Models\DiningTable;
use App\Models\TableBookingSlot;
use App\TableBooking\TableAvailability;
use App\TableBooking\TableCalendar;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Finds the slot and table for a start time. Call inside a transaction,
 * before any other read: the lock on the store's row is what keeps two
 * customers from getting the last table of a slot at the same moment.
 */
trait ClaimsATable
{
    private function lockStore(int $sellerId): void
    {
        DB::table('sellers')->where('id', $sellerId)->lockForUpdate()->first();
    }

    /** @return array{start: CarbonImmutable, end: CarbonImmutable, table: DiningTable, taken: list<int>, slot: TableBookingSlot} */
    private function claimTable(TableCalendar $calendar, int $sellerId, CarbonImmutable $startsAt, int $guests, ?int $ignoreBookingId = null): array
    {
        $day = $calendar->on($sellerId, $startsAt, $guests, $ignoreBookingId);

        if ($day->notice !== null) {
            throw new TableBookingRefusedException($day->notice, $day->field);
        }

        $slot = $day->times[$startsAt->format('H:i')] ?? null;

        if ($slot === null || ! $slot['start']->equalTo($startsAt)) {
            throw new TableBookingRefusedException(TableAvailability::TAKEN, 'time');
        }

        return $slot;
    }
}
