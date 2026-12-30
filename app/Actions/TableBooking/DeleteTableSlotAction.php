<?php

declare(strict_types=1);

namespace App\Actions\TableBooking;

use App\Actions\TableBooking\Concerns\DeletesTableSlots;
use App\Models\TableBookingSlot;
use Carbon\CarbonImmutable;

/**
 * Deletes one table slot, on one date or every week. Refused while a live
 * booking still to come stands on it: the seller switches it off instead.
 */
final class DeleteTableSlotAction
{
    use DeletesTableSlots;

    public function handle(int $sellerId, int $slotId, CarbonImmutable $day, bool $everyWeek): void
    {
        $this->change($sellerId, $slotId, $day, function (TableBookingSlot $slot) use ($sellerId, $day, $everyWeek): void {
            $result = $this->deleteSlots($sellerId, [$day->format('Y-m-d') => collect([$slot])], $everyWeek);

            $this->refuseBooked($result->bookings, 'Switch it off instead: no new bookings, and these stay.');
        });
    }
}
