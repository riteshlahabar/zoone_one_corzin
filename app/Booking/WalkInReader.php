<?php

declare(strict_types=1);

namespace App\Booking;

use App\Models\Booking;
use App\Models\ProviderSlot;
use App\Models\ServiceWalkIn;
use App\Repositories\Contracts\ServiceWalkInRepositoryContract;
use App\Support\IstDate;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/** Counts the bookings and walk-ins on each slot of a provider's day. */
final class WalkInReader
{
    public function __construct(private readonly ServiceWalkInRepositoryContract $walkIns) {}

    /**
     * @param  CarbonImmutable  $day  IST
     * @param  Collection<int, ProviderSlot>  $slots  of that day (SlotResolver)
     * @param  Collection<int, Booking>  $bookings  live on that day (SlotBookings::between)
     * @return Collection<int, WalkInSlot> by slot id
     */
    public function read(int $sellerId, CarbonImmutable $day, Collection $slots, Collection $bookings): Collection
    {
        $walkIns = $this->walkIns->holding($sellerId, StoredTime::of($day->startOfDay()), StoredTime::of($day->addDay()->startOfDay()));
        $now = IstDate::now();

        return $slots->mapWithKeys(function (ProviderSlot $slot) use ($day, $bookings, $walkIns, $now): array {
            $start = $day->setTimeFromTimeString($slot->startLabel());
            // Of unknown length: only its start, as in SlotBookings.
            $end = $start->addMinutes($slot->duration_minutes ?? 1);

            return [$slot->id => new WalkInSlot(
                start: $start,
                end: $end,
                over: $end <= $now,
                active: $slot->is_active,
                capacity: $slot->capacity,
                booked: SlotBookings::onSlot($bookings, $slot, $day->format('Y-m-d'))->count(),
                walkIns: $walkIns->filter(fn (ServiceWalkIn $walkIn): bool => $walkIn->starts_at < $end && $walkIn->ends_at > $start)->values(),
            )];
        });
    }
}
