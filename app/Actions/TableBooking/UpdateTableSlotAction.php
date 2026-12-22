<?php

declare(strict_types=1);

namespace App\Actions\TableBooking;

use App\Actions\TableBooking\Concerns\ChangesTableSlots;
use App\Actions\TableBooking\Data\TableSlotPlan;
use App\Booking\ClockTime;
use App\Exceptions\TableBookingRefusedException;
use App\Models\TableBookingSlot;
use App\Repositories\Contracts\DiningTableRepositoryContract;
use App\Support\IstDate;
use App\TableBooking\TableSlotClashes;
use App\TableBooking\TableSlotOptions;
use Carbon\CarbonImmutable;

/**
 * Changes the time, the number of tables and what customers may book (Table
 * only, Table + order food now; null keeps them) of one slot, on one date or
 * on every week of a repeating one. Dates changed on their own keep their
 * own values. Never fewer tables than are booked, never more than are
 * switched on, and never over another slot of the same date. Bookings
 * already made keep what they chose.
 */
final class UpdateTableSlotAction
{
    use ChangesTableSlots;

    /** @param  ?list<string>  $options  TableSlotOptions values ticked */
    public function handle(int $sellerId, int $slotId, CarbonImmutable $day, bool $everyWeek, string $time, int|string $tables, ?array $options = null): void
    {
        if (! ClockTime::isValid($time)) {
            throw new TableBookingRefusedException('Enter a start time like 07:00 PM.', 'time');
        }

        $columns = $options === null ? [] : TableSlotOptions::columns($options);

        $this->change($sellerId, $slotId, $day, function (TableBookingSlot $slot) use ($sellerId, $day, $everyWeek, $time, $tables, $columns): void {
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
                $this->refuseClash($sellerId, $slot, $day, $everyWeek, $time);
            }

            $row = $everyWeek ? $slot : $this->rowForDate($slot, $day);
            $row->fill(['starts_at' => $time.':00', 'tables' => (int) $tables, ...$columns])->save();
        });
    }

    /** Two slots of one date may touch, never overlap; every week counts each of its dates. */
    private function refuseClash(int $sellerId, TableBookingSlot $slot, CarbonImmutable $day, bool $everyWeek, string $time): void
    {
        $clashes = app(TableSlotClashes::class);
        $clash = $everyWeek
            ? $clashes->everyWeek($clashes->weekRows($sellerId, substr((string) $slot->starts_on, 0, 10), $slot->ends_on === null ? null : substr((string) $slot->ends_on, 0, 10)), $slot->weekday, $time, $slot->duration_minutes, $slot->id)
            : $clashes->onDateOf($sellerId, $day, $time, $slot->duration_minutes, $slot->id);

        if ($clash !== null) {
            throw new TableBookingRefusedException($clash, 'time');
        }

        if (! $everyWeek && $day->format('Y-m-d').' '.$time <= IstDate::now()->format('Y-m-d H:i')) {
            throw new TableBookingRefusedException('That time today is over.', 'time');
        }
    }
}
