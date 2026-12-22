<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Models\TableBookingSlot;
use Illuminate\Support\Collection;

/** A restaurant's time slot rows. Which apply on a date is App\TableBooking\TableSlotResolver's call. */
interface TableBookingSlotRepositoryContract
{
    /**
     * Rows of dates from $from to $to (Y-m-d), and repeating rows whose period touches it.
     *
     * @return Collection<int, TableBookingSlot>
     */
    public function between(int $sellerId, string $from, string $to): Collection;

    /** A repeating slot of this weekday and time ("19:00") whose period touches [from, to]; null is an open end. */
    public function repeatingExists(int $sellerId, int $weekday, string $time, ?string $from, ?string $to, ?int $exceptId = null): bool;

    /** Any slot switched on for a date from $from on. */
    public function hasActiveFrom(int $sellerId, string $from): bool;
}
