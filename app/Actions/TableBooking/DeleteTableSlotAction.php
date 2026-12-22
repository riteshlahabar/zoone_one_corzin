<?php

declare(strict_types=1);

namespace App\Actions\TableBooking;

use App\Actions\TableBooking\Concerns\ChangesTableSlots;
use App\Models\TableBookingSlot;
use Carbon\CarbonImmutable;

/**
 * Deletes one table slot, on one date or every week. Refused while a live
 * booking still to come stands on it: the seller switches it off instead.
 */
final class DeleteTableSlotAction
{
    use ChangesTableSlots;

    public function handle(int $sellerId, int $slotId, CarbonImmutable $day, bool $everyWeek): void
    {
        $this->change($sellerId, $slotId, $day, function (TableBookingSlot $slot) use ($day, $everyWeek): void {
            $everyWeek = $everyWeek && $slot->repeats();
            $this->refuseWhenBooked($slot, $everyWeek ? null : $day, 'Switch it off instead: no new bookings, and these stay.');

            if ($everyWeek || (! $slot->repeats() && $slot->replaces_slot_id === null)) {
                // The dates that replace a repeating slot go with it (foreign key).
                $slot->delete();

                return;
            }

            // The row stays, hidden, or the repeating slot would come back on this date.
            $this->rowForDate($slot, $day)->fill(['is_removed' => true])->save();
        });
    }
}
