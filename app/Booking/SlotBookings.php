<?php

declare(strict_types=1);

namespace App\Booking;

use App\Models\Booking;
use App\Models\ProviderSlot;
use App\Repositories\Contracts\BookingRepositoryContract;
use App\Support\IstDate;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Which live bookings stand on a provider's slots. A booking longer than one
 * slot also takes a place on the slots it runs into.
 */
final class SlotBookings
{
    public function __construct(
        private readonly BookingRepositoryContract $bookings,
        private readonly SlotResolver $resolver,
    ) {}

    /** @return Collection<int, Booking> live ones that take time on these IST dates, both included */
    public function between(int $sellerId, CarbonImmutable $from, CarbonImmutable $to): Collection
    {
        return $this->bookings->liveBetween(
            $sellerId,
            StoredTime::of($from->startOfDay()),
            StoredTime::of($to->addDay()->startOfDay()),
        );
    }

    /**
     * Those of $bookings that take a place on this slot on a date (Y-m-d).
     *
     * @param  Collection<int, Booking>  $bookings
     * @return Collection<int, Booking>
     */
    public static function onSlot(Collection $bookings, ProviderSlot $slot, string $date): Collection
    {
        $start = CarbonImmutable::createFromFormat('!Y-m-d H:i', $date.' '.$slot->startLabel(), IstDate::TIMEZONE);
        // Of unknown length: only what is under way at its start.
        $end = $start->addMinutes($slot->duration_minutes ?? 1);

        return $bookings->filter(fn (Booking $b): bool => $b->starts_at < $end && $b->ends_at > $start)->values();
    }

    /** The places taken on one date, or with no date the most on any date of a repeating slot. */
    public function booked(ProviderSlot $slot, ?CarbonImmutable $onDay = null): int
    {
        $sellerId = (int) $slot->seller_id;

        if ($onDay !== null) {
            return self::onSlot($this->between($sellerId, $onDay, $onDay), $slot, $onDay->format('Y-m-d'))->count();
        }

        $today = IstDate::today();
        $bookings = $this->between($sellerId, $today, $today->addYear());

        if ($bookings->isEmpty()) {
            return 0;
        }

        $last = CarbonImmutable::instance($bookings->max('ends_at'))->setTimezone(IstDate::TIMEZONE)->startOfDay();

        // A date changed on its own keeps its own capacity, so only this very row counts.
        return (int) collect($this->resolver->between($sellerId, $today, $last))
            ->filter(fn (Collection $slots): bool => $slots->contains('id', $slot->id))
            ->map(fn (Collection $slots, string $date): int => self::onSlot($bookings, $slot, $date)->count())
            ->max();
    }

    /**
     * Bookings that start on the slot from today on, and requests to move one
     * to it: on one date, or with no date on every date of a repeating slot.
     */
    public function count(int $sellerId, ProviderSlot $slot, ?CarbonImmutable $onDay = null): int
    {
        return self::countOn($this->held($sellerId, $onDay), $slot);
    }

    /**
     * What count() counts, for all slots at once: the slot each such booking
     * or request is on, once for each of them.
     *
     * @return Collection<int, array{date: string, slot: ProviderSlot}>
     */
    public function held(int $sellerId, ?CarbonImmutable $onDay = null): Collection
    {
        $starts = $this->bookings->liveStarts($sellerId)
            ->map(fn (CarbonImmutable $at): CarbonImmutable => $at->setTimezone(IstDate::TIMEZONE))
            ->filter(fn (CarbonImmutable $at): bool => $onDay === null || $at->isSameDay($onDay));

        if ($starts->isEmpty()) {
            return collect();
        }

        $days = $this->resolver->between($sellerId, $starts->min()->startOfDay(), $starts->max()->startOfDay());

        return $starts->map(fn (CarbonImmutable $at): array => [
            'date' => $at->format('Y-m-d'),
            'slot' => $days[$at->format('Y-m-d')]->first(fn (ProviderSlot $s): bool => $s->startLabel() === $at->format('H:i')),
        ])->filter(fn (array $held): bool => $held['slot'] !== null)->values();
    }

    /** @param  Collection<int, array{date: string, slot: ProviderSlot}>  $held  from held(), of the dates that count */
    public static function countOn(Collection $held, ProviderSlot $slot): int
    {
        return $held->filter(fn (array $h): bool => $h['slot']->id === $slot->id || $h['slot']->replaces_slot_id === $slot->id)->count();
    }
}
