<?php

declare(strict_types=1);

namespace App\Actions\Booking;

use App\Actions\Booking\Concerns\ChangesProviderSlots;
use App\Actions\Booking\Data\SlotPlan;
use App\Exceptions\BookingBlockedException;
use App\Models\ProviderSlot;
use App\Repositories\Contracts\ProviderSlotRepositoryContract;
use App\Support\IstDate;
use Carbon\CarbonImmutable;

/**
 * Changes the time and capacity of one slot, on one date or on every week of
 * a repeating one. Dates changed on their own before keep their own values.
 */
final class UpdateProviderSlotAction
{
    use ChangesProviderSlots;

    public function handle(int $sellerId, int $slotId, CarbonImmutable $day, bool $everyWeek, string $time, int|string $capacity): void
    {
        if (! SlotPlan::isTime($time)) {
            throw new BookingBlockedException('Enter a start time like 09:30 AM.', 'time');
        }

        if (($error = SlotPlan::capacityError($capacity)) !== null) {
            throw new BookingBlockedException($error, 'capacity');
        }

        $this->change($sellerId, $slotId, $day, function (ProviderSlot $slot) use ($sellerId, $day, $everyWeek, $time, $capacity): void {
            $everyWeek = $everyWeek && $slot->repeats();

            if ($time !== $slot->startLabel()) {
                $this->refuseWhenBooked($slot, $everyWeek ? null : $day, 'Keep its time, or switch it off and create a new slot.');
                $this->refuseTakenTime($sellerId, $slot, $day, $everyWeek, $time);
            }

            $row = $everyWeek ? $slot : $this->rowForDate($slot, $day);
            $row->fill(['starts_at' => $time.':00', 'capacity' => (int) $capacity])->save();
        });
    }

    private function refuseTakenTime(int $sellerId, ProviderSlot $slot, CarbonImmutable $day, bool $everyWeek, string $time): void
    {
        $taken = $everyWeek
            ? app(ProviderSlotRepositoryContract::class)->repeatingExists($sellerId, $slot->weekday, $time, $slot->starts_on, $slot->ends_on, $slot->id)
            : $this->resolver->on($sellerId, $day)->contains(fn (ProviderSlot $other): bool => $other->id !== $slot->id && $other->startLabel() === $time);

        if ($taken) {
            throw new BookingBlockedException('You already have a slot at that time.', 'time');
        }

        if (! $everyWeek && $day->format('Y-m-d').' '.$time <= IstDate::now()->format('Y-m-d H:i')) {
            throw new BookingBlockedException('That time today is over.', 'time');
        }
    }
}
