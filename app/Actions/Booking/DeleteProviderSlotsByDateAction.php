<?php

declare(strict_types=1);

namespace App\Actions\Booking;

use App\Actions\Booking\Concerns\DeletesProviderSlots;
use App\Booking\SlotDateRange;
use App\Booking\SlotDeleteResult;

/**
 * Deletes every slot of a range of dates. A repeating slot goes on those
 * dates only; slots with a live booking stay.
 */
final class DeleteProviderSlotsByDateAction
{
    use DeletesProviderSlots;

    public function handle(int $sellerId, SlotDateRange $dates): SlotDeleteResult
    {
        return $this->locked($sellerId, fn (): SlotDeleteResult => $this->deleteSlots(
            $sellerId,
            $this->resolver->between($sellerId, $dates->from, $dates->to),
            everyWeek: false,
        ));
    }
}
