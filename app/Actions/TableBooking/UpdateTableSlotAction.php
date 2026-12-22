<?php

declare(strict_types=1);

namespace App\Actions\TableBooking;

use App\Actions\TableBooking\Concerns\ChangesTableSlots;
use App\Actions\TableBooking\Data\TableSlotPlan;
use App\Booking\ClockTime;
use App\Exceptions\TableBookingRefusedException;
use App\Models\TableBookingSlot;
use App\Repositories\Contracts\DiningTableRepositoryContract;
use App\Repositories\Contracts\TableBookingSlotRepositoryContract;
use App\Support\IstDate;
use Carbon\CarbonImmutable;

/**
 * Changes the time and the number of tables of one slot, on one date or on
 * every week of a repeating one. Dates changed on their own keep their own
 * values. Never fewer tables than are booked, never more than are switched on.
 */
final class UpdateTableSlotAction
{
    use ChangesTableSlots;

    public function handle(int $sellerId, int $slotId, CarbonImmutable $day, bool $everyWeek, string $time, int|string $tables): void
    {
        if (! ClockTime::isValid($time)) {
            throw new TableBookingRefusedException('Enter a start time like 07:00 PM.', 'time');
        }

        $this->change($sellerId, $slotId, $day, function (TableBookingSlot $slot) use ($sellerId, $day, $everyWeek, $time, $tables): void {
            $error = TableSlotPlan::tablesError($tables, app(DiningTableRepositoryContract::class)->activeForSeller($sellerId)->count());

            if ($error !== null) {
                throw new TableBookingRefusedException($error, 'tables');
            }

            $everyWeek = $everyWeek && $slot->repeats();
            $booked = $this->bookings->most($sellerId, $slot, $everyWeek ? null : $day);

            if ((int) $tables < $booked) {
                throw new TableBookingRefusedException("{$booked} tables are already booked in this slot. Keep at least {$booked}.", 'tables');
            }

            if ($time !== $slot->startLabel()) {
                $this->refuseWhenBooked($slot, $everyWeek ? null : $day, 'Keep its time, or switch it off and create a new slot.');
                $this->refuseTakenTime($sellerId, $slot, $day, $everyWeek, $time);
            }

            $row = $everyWeek ? $slot : $this->rowForDate($slot, $day);
            $row->fill(['starts_at' => $time.':00', 'tables' => (int) $tables])->save();
        });
    }

    private function refuseTakenTime(int $sellerId, TableBookingSlot $slot, CarbonImmutable $day, bool $everyWeek, string $time): void
    {
        $taken = $everyWeek
            ? app(TableBookingSlotRepositoryContract::class)->repeatingExists($sellerId, $slot->weekday, $time, $slot->starts_on, $slot->ends_on, $slot->id)
            : $this->resolver->on($sellerId, $day)->contains(fn (TableBookingSlot $other): bool => $other->id !== $slot->id && $other->startLabel() === $time);

        if ($taken) {
            throw new TableBookingRefusedException('You already have a slot at that time.', 'time');
        }

        if (! $everyWeek && $day->format('Y-m-d').' '.$time <= IstDate::now()->format('Y-m-d H:i')) {
            throw new TableBookingRefusedException('That time today is over.', 'time');
        }
    }
}
