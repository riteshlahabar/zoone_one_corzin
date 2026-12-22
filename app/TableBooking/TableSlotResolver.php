<?php

declare(strict_types=1);

namespace App\TableBooking;

use App\Models\TableBookingSlot;
use App\Repositories\Contracts\TableBookingSlotRepositoryContract;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Which time slots a restaurant has on a real date, as App\Booking\SlotResolver
 * answers it for services:
 *
 * 1. the rows made for that date, and
 * 2. the repeating rows of its weekday whose period covers it, except those a
 *    row of that date replaces.
 *
 * At one start time the date's own row wins. Switched-off slots are included
 * (the seller still sees them); customers go through openOn().
 */
final class TableSlotResolver
{
    public function __construct(private readonly TableBookingSlotRepositoryContract $slots) {}

    /** @return Collection<int, TableBookingSlot> earliest first, switched-off ones too */
    public function on(int $sellerId, CarbonImmutable $istDay): Collection
    {
        return $this->between($sellerId, $istDay, $istDay)[$istDay->format('Y-m-d')];
    }

    /** @return Collection<int, TableBookingSlot> the ones a customer may book */
    public function openOn(int $sellerId, CarbonImmutable $istDay): Collection
    {
        return $this->on($sellerId, $istDay)->where('is_active', true)->values();
    }

    /** @return array<string, Collection<int, TableBookingSlot>> every date of the range, by Y-m-d */
    public function between(int $sellerId, CarbonImmutable $from, CarbonImmutable $to): array
    {
        $rows = $this->slots->between($sellerId, $from->format('Y-m-d'), $to->format('Y-m-d'));
        $dated = $rows->whereNotNull('slot_date')->groupBy(fn (TableBookingSlot $slot): string => substr((string) $slot->slot_date, 0, 10));
        $weekly = $rows->whereNull('slot_date')->groupBy('weekday');
        $days = [];

        for ($day = $from->startOfDay(); $day <= $to; $day = $day->addDay()) {
            $date = $day->format('Y-m-d');
            $own = $dated->get($date, collect());
            $replaced = $own->pluck('replaces_slot_id')->filter()->all();

            $repeating = $weekly->get($day->isoWeekday(), collect())->filter(
                fn (TableBookingSlot $slot): bool => ($slot->starts_on === null || substr((string) $slot->starts_on, 0, 10) <= $date)
                    && ($slot->ends_on === null || substr((string) $slot->ends_on, 0, 10) >= $date)
                    && ! in_array($slot->id, $replaced, true),
            );

            $days[$date] = $own->where('is_removed', false)->concat($repeating)
                ->unique(fn (TableBookingSlot $slot): string => $slot->startLabel())
                ->sortBy(fn (TableBookingSlot $slot): string => $slot->startLabel())
                ->values();
        }

        return $days;
    }
}
