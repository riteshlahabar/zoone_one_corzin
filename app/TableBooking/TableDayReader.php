<?php

declare(strict_types=1);

namespace App\TableBooking;

use App\Booking\StoredTime;
use App\Models\DiningTable;
use App\Models\TableBookingSlot;
use App\Repositories\Contracts\DiningTableRepositoryContract;
use App\Repositories\Contracts\TableBookingRepositoryContract;
use App\Repositories\Contracts\TableBookingSetupRepositoryContract;
use App\Repositories\Contracts\TableWalkInRepositoryContract;
use App\Support\IstDate;

/** Reads one restaurant's tables, slots, bookings and walk-ins of today (IST) into a TableDay. */
final class TableDayReader
{
    public function __construct(
        private readonly DiningTableRepositoryContract $tables,
        private readonly TableSlotResolver $slots,
        private readonly TableBookingSetupRepositoryContract $setup,
        private readonly TableBookingRepositoryContract $bookings,
        private readonly TableWalkInRepositoryContract $walkIns,
    ) {}

    public function today(int $sellerId): TableDay
    {
        $now = IstDate::now();
        $day = $now->startOfDay();
        $closed = $this->setup->isClosedOn($sellerId, $day);

        $slots = $this->slots->on($sellerId, $day)->map(function (TableBookingSlot $slot) use ($day, $now, $closed): TableDaySlot {
            $start = $day->setTimeFromTimeString($slot->startLabel());
            $end = $start->addMinutes($slot->duration_minutes);

            return new TableDaySlot($start, $end, $slot->is_active && ! $closed, $end <= $now, $start <= $now && $end > $now);
        })->toBase();

        // The last slot may run past midnight.
        $from = StoredTime::of($day);
        $to = StoredTime::of(max($day->addDay(), $slots->max('end')));

        return new TableDay(
            $now,
            $closed,
            $this->tables->queryForSeller($sellerId)->get()->toBase()
                ->sortBy(fn (DiningTable $table): string => $table->name, SORT_NATURAL | SORT_FLAG_CASE)->values(),
            $slots,
            $this->bookings->holding($sellerId, $from, $to)->toBase(),
            $this->bookings->finished($sellerId, $from, $to)->toBase(),
            $this->walkIns->holding($sellerId, $from, $to),
        );
    }
}
