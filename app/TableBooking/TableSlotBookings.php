<?php

declare(strict_types=1);

namespace App\TableBooking;

use App\Models\TableBookingSlot;
use App\Repositories\Contracts\TableBookingRepositoryContract;
use App\Support\IstDate;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Live table bookings still to come on a slot: a request not yet answered,
 * or a confirmed one. Rejected, cancelled and expired ones let go.
 */
final class TableSlotBookings
{
    public function __construct(
        private readonly TableBookingRepositoryContract $bookings,
        private readonly TableSlotResolver $resolver,
    ) {}

    /** On one date, or with no date on every date of a repeating slot. */
    public function count(int $sellerId, TableBookingSlot $slot, ?CarbonImmutable $onDay = null): int
    {
        return array_sum($this->perDate($sellerId, $slot, $onDay));
    }

    /** The most booked on any one date: a slot may not offer fewer tables. */
    public function most(int $sellerId, TableBookingSlot $slot, ?CarbonImmutable $onDay = null): int
    {
        return max([0, ...array_values($this->perDate($sellerId, $slot, $onDay))]);
    }

    /** @return array<string, int> by start time ("19:00"), the bookings still to come on one date */
    public function byTimeOn(int $sellerId, CarbonImmutable $day): array
    {
        return $this->starts($sellerId)
            ->filter(fn (CarbonImmutable $at): bool => $at->isSameDay($day))
            ->countBy(fn (CarbonImmutable $at): string => $at->format('H:i'))
            ->all();
    }

    /** @return array<string, int> by Y-m-d, the bookings still to come */
    public function byDate(int $sellerId): array
    {
        return $this->starts($sellerId)->countBy(fn (CarbonImmutable $at): string => $at->format('Y-m-d'))->all();
    }

    /**
     * What count() counts, for all slots at once: the slot each such booking
     * is on, once for each of them.
     *
     * @return Collection<int, array{date: string, slot: TableBookingSlot}>
     */
    public function held(int $sellerId, ?CarbonImmutable $onDay = null): Collection
    {
        $starts = $this->starts($sellerId)->filter(fn (CarbonImmutable $at): bool => $onDay === null || $at->isSameDay($onDay));

        if ($starts->isEmpty()) {
            return collect();
        }

        $days = $this->resolver->between($sellerId, $starts->min()->startOfDay(), $starts->max()->startOfDay());

        return $starts->map(fn (CarbonImmutable $at): array => [
            'date' => $at->format('Y-m-d'),
            'slot' => $days[$at->format('Y-m-d')]->first(fn (TableBookingSlot $s): bool => $s->startLabel() === $at->format('H:i')),
        ])->filter(fn (array $held): bool => $held['slot'] !== null)->values();
    }

    /** @param  Collection<int, array{date: string, slot: TableBookingSlot}>  $held  from held(), of the dates that count */
    public static function countOn(Collection $held, TableBookingSlot $slot): int
    {
        return self::onSlot($held, $slot)->count();
    }

    /** @return array<string, int> by Y-m-d */
    private function perDate(int $sellerId, TableBookingSlot $slot, ?CarbonImmutable $onDay): array
    {
        return self::onSlot($this->held($sellerId, $onDay), $slot)->countBy('date')->all();
    }

    /**
     * Those on the slot itself, or on a date changed on its own that stands in for it.
     *
     * @param  Collection<int, array{date: string, slot: TableBookingSlot}>  $held
     * @return Collection<int, array{date: string, slot: TableBookingSlot}>
     */
    private static function onSlot(Collection $held, TableBookingSlot $slot): Collection
    {
        return $held->filter(fn (array $h): bool => $h['slot']->id === $slot->id || $h['slot']->replaces_slot_id === $slot->id);
    }

    /** @return Collection<int, CarbonImmutable> IST */
    private function starts(int $sellerId): Collection
    {
        return $this->bookings->upcomingStarts($sellerId)->map(fn (CarbonImmutable $at): CarbonImmutable => $at->setTimezone(IstDate::TIMEZONE));
    }
}
