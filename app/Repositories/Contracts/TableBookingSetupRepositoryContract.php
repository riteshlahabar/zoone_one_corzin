<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Models\TableBookingClosure;
use App\TableBooking\TableBookingSettings;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/** How one restaurant takes table bookings: its switch and closed dates. Slots: TableBookingSlotRepositoryContract. */
interface TableBookingSetupRepositoryContract
{
    public function settings(int $sellerId): TableBookingSettings;

    /** Closed for table bookings, or a holiday of the shop itself. */
    public function isClosedOn(int $sellerId, CarbonImmutable $day): bool;

    /** @return list<string> the Y-m-d dates from $from to $to that isClosedOn() */
    public function closedDatesBetween(int $sellerId, CarbonImmutable $from, CarbonImmutable $to): array;

    public function findClosure(int $sellerId, CarbonImmutable $day): ?TableBookingClosure;

    /** @return Collection<int, TableBookingClosure> today and later */
    public function upcomingClosures(int $sellerId): Collection;
}
