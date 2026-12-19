<?php

declare(strict_types=1);

namespace App\Booking;

use App\Models\ProviderSlot;
use App\Repositories\Contracts\BookingRepositoryContract;
use App\Support\IstDate;
use Carbon\CarbonImmutable;

/**
 * How many live bookings still to come stand on a slot: booked times, and
 * times a customer or the provider has asked to move one to.
 */
final class SlotBookings
{
    public function __construct(
        private readonly BookingRepositoryContract $bookings,
        private readonly SlotResolver $resolver,
    ) {}

    /** On one date, or with no date on every date of a repeating slot. */
    public function count(int $sellerId, ProviderSlot $slot, ?CarbonImmutable $onDay = null): int
    {
        $starts = $this->bookings->upcomingStarts($sellerId)
            ->map(fn (CarbonImmutable $at): CarbonImmutable => $at->setTimezone(IstDate::TIMEZONE))
            ->filter(fn (CarbonImmutable $at): bool => $onDay === null || $at->isSameDay($onDay));

        if ($starts->isEmpty()) {
            return 0;
        }

        $days = $this->resolver->between($sellerId, $starts->min()->startOfDay(), $starts->max()->startOfDay());

        return $starts->filter(function (CarbonImmutable $at) use ($days, $slot): bool {
            $held = $days[$at->format('Y-m-d')]->first(fn (ProviderSlot $s): bool => $s->startLabel() === $at->format('H:i'));

            return $held !== null && ($held->id === $slot->id || $held->replaces_slot_id === $slot->id);
        })->count();
    }
}
