<?php

declare(strict_types=1);

namespace App\TableBooking;

use App\Actions\TableBooking\Data\TableSlotPlan;
use App\Booking\ClockTime;
use App\Models\TableBookingSlot;
use App\Repositories\Contracts\TableBookingSlotRepositoryContract;
use App\Support\IstDate;
use App\Support\TradingHours;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Two table slots of one date may touch, never overlap, as service slots.
 * Says in words which slot a new or moved one would clash with, or null.
 */
final class TableSlotClashes
{
    public function __construct(
        private readonly TableSlotResolver $resolver,
        private readonly TableBookingSlotRepositoryContract $slots,
    ) {}

    /**
     * @param  Collection<int, TableBookingSlot>  $others  the slots of that date
     * @param  ?int  $exceptId  the slot being moved, and the rows that stand in for it
     */
    public function onDate(Collection $others, CarbonImmutable $day, string $time, int $minutes, ?int $exceptId = null): ?string
    {
        $clash = $this->first($others, $time, $minutes, $exceptId);

        return $clash === null ? null : $this->words($clash, 'on '.$day->format('l').' '.IstDate::date($day));
    }

    public function onDateOf(int $sellerId, CarbonImmutable $day, string $time, int $minutes, ?int $exceptId = null): ?string
    {
        return $this->onDate($this->resolver->on($sellerId, $day), $day, $time, $minutes, $exceptId);
    }

    /**
     * Every week on $weekday: the repeating slots of that weekday and the
     * slots of its single dates, from $rows (see weekRows()).
     *
     * @param  Collection<int, TableBookingSlot>  $rows
     */
    public function everyWeek(Collection $rows, int $weekday, string $time, int $minutes, ?int $exceptId = null): ?string
    {
        $clash = $this->first($rows->filter(fn (TableBookingSlot $s): bool => $s->weekday === $weekday && ! $s->is_removed), $time, $minutes, $exceptId);

        return match (true) {
            $clash === null => null,
            $clash->repeats() => $this->words($clash, 'every '.TradingHours::DAY_NAMES[$weekday]),
            default => $this->words($clash, 'on '.TradingHours::DAY_NAMES[$weekday].' '.IstDate::date(IstDate::parseDate(substr((string) $clash->slot_date, 0, 10)))),
        };
    }

    /**
     * The rows that can share a date with a slot repeating from $from to $to
     * (Y-m-d; null is no end), today and later.
     *
     * @return Collection<int, TableBookingSlot>
     */
    public function weekRows(int $sellerId, string $from, ?string $to): Collection
    {
        $from = max($from, IstDate::today()->format('Y-m-d'));
        $end = $to ?? IstDate::today()->addDays(TableSlotPlan::MAX_AHEAD_DAYS + 7)->format('Y-m-d');

        return $from > $end ? collect() : $this->slots->between($sellerId, $from, $end);
    }

    /** @param  Collection<int, TableBookingSlot>  $others */
    private function first(Collection $others, string $time, int $minutes, ?int $exceptId): ?TableBookingSlot
    {
        $start = ClockTime::minutes($time);
        $end = $start + $minutes;

        return $others->first(function (TableBookingSlot $other) use ($start, $end, $exceptId): bool {
            $from = ClockTime::minutes($other->startLabel());

            return ! ($exceptId !== null && ($other->id === $exceptId || $other->replaces_slot_id === $exceptId))
                && $start < $from + $other->duration_minutes && $end > $from;
        });
    }

    private function words(TableBookingSlot $clash, string $when): string
    {
        return "This clashes with the {$clash->rangeLabel()} slot {$when}.";
    }
}
