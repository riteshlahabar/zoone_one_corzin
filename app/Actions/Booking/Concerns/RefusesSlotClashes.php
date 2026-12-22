<?php

declare(strict_types=1);

namespace App\Actions\Booking\Concerns;

use App\Booking\ClockTime;
use App\Exceptions\BookingBlockedException;
use App\Models\ProviderSlot;
use App\Support\IstDate;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * The rules one slot must meet, whether new or moved. The class using it holds
 * $bookings (SlotBookings).
 */
trait RefusesSlotClashes
{
    /**
     * Two slots of one date may touch, never overlap. A slot of unknown length
     * counts as its start time only.
     *
     * @param  Collection<int, ProviderSlot>  $others  the other slots of the date, switched-off ones too
     * @param  string  $date  Y-m-d
     */
    private function refuseClash(Collection $others, string $time, ?int $minutes, string $date): void
    {
        $start = ClockTime::minutes($time);
        $end = $start + ($minutes ?? 1);

        $clash = $others->first(function (ProviderSlot $other) use ($start, $end): bool {
            $from = ClockTime::minutes($other->startLabel());

            return $start < $from + ($other->duration_minutes ?? 1) && $end > $from;
        });

        if ($clash !== null) {
            $hours = ProviderSlot::clock($clash->startLabel())
                .($clash->endLabel() === null ? '' : ' to '.ProviderSlot::clock($clash->endLabel()));

            throw new BookingBlockedException(
                "That time overlaps your {$hours} slot on ".IstDate::date(IstDate::parseDate($date)).'.', 'time');
        }
    }

    private function refusePastMidnight(string $time, ?int $minutes): void
    {
        if (ClockTime::minutes($time) + (int) $minutes > ClockTime::DAY) {
            throw new BookingBlockedException('The slot would run past midnight. Choose an earlier time.', 'time');
        }
    }

    private function refusePassed(string $date, string $time): void
    {
        if ($date.' '.$time <= IstDate::now()->format('Y-m-d H:i')) {
            throw new BookingBlockedException('That time today is over.', 'time');
        }
    }

    /** @param ?CarbonImmutable $day null for every date of a repeating slot */
    private function refuseBelowBooked(ProviderSlot $slot, ?CarbonImmutable $day, int $capacity): void
    {
        $booked = $this->bookings->booked($slot, $day);

        if ($capacity < $booked) {
            throw new BookingBlockedException(
                "{$booked} ".($booked === 1 ? 'place is' : 'places are').' already booked'
                .($day === null ? ' on one of its dates' : '').". Capacity cannot be below {$booked}.", 'capacity');
        }
    }
}
