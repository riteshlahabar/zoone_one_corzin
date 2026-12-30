<?php

declare(strict_types=1);

namespace App\Actions\TableBooking;

use App\Actions\TableBooking\Concerns\DeletesTableSlots;
use App\Booking\SlotDateRange;
use App\Booking\SlotDeleteResult;

/**
 * Deletes every table slot of a range of dates. A repeating slot goes on those
 * dates only; slots with a live booking still to come stay.
 */
final class DeleteTableSlotsByDateAction
{
    use DeletesTableSlots;

    public function handle(int $sellerId, SlotDateRange $dates): SlotDeleteResult
    {
        return $this->locked($sellerId, fn (): SlotDeleteResult => $this->deleteSlots(
            $sellerId,
            $this->resolver->between($sellerId, $dates->from, $dates->to),
            everyWeek: false,
        ));
    }
}
