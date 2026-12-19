<?php

declare(strict_types=1);

namespace App\Booking;

use App\Models\ProviderSlot;
use App\Repositories\Contracts\ProviderSlotRepositoryContract;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Which slots a provider has on a real date. The one place that answers it:
 *
 * 1. the rows made for that date, and
 * 2. the repeating rows of its weekday whose period covers it, except those a
 *    row of that date replaces.
 *
 * At one start time the date's own row wins. Slots switched off are included
 * (the seller still sees them); customers go through openOn().
 */
final class SlotResolver
{
    public function __construct(private readonly ProviderSlotRepositoryContract $slots) {}

    /** @return Collection<int, ProviderSlot> earliest first, switched-off ones too */
    public function on(int $sellerId, CarbonImmutable $istDay): Collection
    {
        return $this->between($sellerId, $istDay, $istDay)[$istDay->format('Y-m-d')];
    }

    /** @return Collection<int, ProviderSlot> the ones a customer may book */
    public function openOn(int $sellerId, CarbonImmutable $istDay): Collection
    {
        return $this->on($sellerId, $istDay)->where('is_active', true)->values();
    }

    /** @return array<string, Collection<int, ProviderSlot>> every date of the range, by Y-m-d */
    public function between(int $sellerId, CarbonImmutable $from, CarbonImmutable $to): array
    {
        $rows = $this->slots->between($sellerId, $from->format('Y-m-d'), $to->format('Y-m-d'));
        $dated = $rows->whereNotNull('slot_date')->groupBy('slot_date');
        $weekly = $rows->whereNull('slot_date')->groupBy('weekday');
        $days = [];

        for ($day = $from->startOfDay(); $day <= $to; $day = $day->addDay()) {
            $date = $day->format('Y-m-d');
            $own = $dated->get($date, collect());
            $replaced = $own->pluck('replaces_slot_id')->filter()->all();

            $repeating = $weekly->get($day->isoWeekday(), collect())->filter(
                fn (ProviderSlot $slot): bool => ($slot->starts_on === null || $slot->starts_on <= $date)
                    && ($slot->ends_on === null || $slot->ends_on >= $date)
                    && ! in_array($slot->id, $replaced, true),
            );

            $days[$date] = $own->where('is_removed', false)->concat($repeating)
                ->unique(fn (ProviderSlot $slot): string => $slot->startLabel())
                ->sortBy(fn (ProviderSlot $slot): string => $slot->startLabel())
                ->values();
        }

        return $days;
    }
}
