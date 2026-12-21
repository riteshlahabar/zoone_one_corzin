<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Models\TableBookingClosure;
use App\Models\TableBookingSession;
use App\TableBooking\TableBookingSettings;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/** How one restaurant takes table bookings: its switches, sessions and closed dates. */
interface TableBookingSetupRepositoryContract
{
    public function settings(int $sellerId): TableBookingSettings;

    /** @return Collection<int, TableBookingSession> Monday first, then by opening time */
    public function sessions(int $sellerId): Collection;

    /** Closed for table bookings, or a holiday of the shop itself. */
    public function isClosedOn(int $sellerId, CarbonImmutable $day): bool;

    public function findClosure(int $sellerId, CarbonImmutable $day): ?TableBookingClosure;

    /** @return Collection<int, TableBookingClosure> today and later */
    public function upcomingClosures(int $sellerId): Collection;
}
