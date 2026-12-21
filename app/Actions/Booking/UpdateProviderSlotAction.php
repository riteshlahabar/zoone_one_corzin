<?php

declare(strict_types=1);

namespace App\Actions\Booking;

use App\Actions\Booking\Concerns\ChangesProviderSlots;
use App\Actions\Booking\Concerns\RefusesSlotClashes;
use App\Actions\Booking\Data\SlotPlan;
use App\Booking\ClockTime;
use App\Exceptions\BookingBlockedException;
use App\Models\ProviderSlot;
use App\Support\IstDate;
use Carbon\CarbonImmutable;

/**
 * Changes the time and capacity of one slot, on one date or on every week of
 * a repeating one. Dates changed on their own before keep their own values.
 */
final class UpdateProviderSlotAction
{
    use ChangesProviderSlots;
    use RefusesSlotClashes;

    public function handle(int $sellerId, int $slotId, CarbonImmutable $day, bool $everyWeek, string $time, int|string $capacity): void
    {
        if (! ClockTime::isValid($time)) {
            throw new BookingBlockedException('Enter the start time.', 'time');
        }

        if (($error = SlotPlan::capacityError($capacity)) !== null) {
            throw new BookingBlockedException($error, 'capacity');
        }

        $this->change($sellerId, $slotId, $day, function (ProviderSlot $slot) use ($sellerId, $day, $everyWeek, $time, $capacity): void {
            $everyWeek = $everyWeek && $slot->repeats();
            $moves = $time !== $slot->startLabel();
            $fewer = (int) $capacity < $slot->capacity;

            if ($moves) {
                $this->refuseWhenBooked($slot, $everyWeek ? null : $day, 'Keep its time, or switch it off and add another slot.');
                $this->refuseTime($sellerId, $slot, $day, $everyWeek, $time);
            }

            $row = $everyWeek ? $slot : $this->rowForDate($slot, $day);
            $row->fill(['starts_at' => $time.':00', 'capacity' => (int) $capacity]);

            // At a new time a long job may already run through it.
            if ($fewer || ($moves && ! $everyWeek)) {
                $this->refuseBelowBooked($row, $everyWeek ? null : $day, (int) $capacity);
            }

            $row->save();
        });
    }

    private function refuseTime(int $sellerId, ProviderSlot $slot, CarbonImmutable $day, bool $everyWeek, string $time): void
    {
        $this->refusePastMidnight($time, $slot->duration_minutes);

        if (! $everyWeek) {
            $this->refusePassed($day->format('Y-m-d'), $time);
        }

        $today = IstDate::today();
        $days = $everyWeek
            ? $this->resolver->between($sellerId, $today, $today->addDays(SlotPlan::MAX_AHEAD_DAYS))
            : [$day->format('Y-m-d') => $this->resolver->on($sellerId, $day)];

        foreach ($days as $date => $slots) {
            if ($slots->contains('id', $slot->id)) {
                $others = $slots->reject(fn (ProviderSlot $other): bool => $other->id === $slot->id);
                $this->refuseClash($others, $time, $slot->duration_minutes, $date);
            }
        }
    }
}
