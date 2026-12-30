<?php

declare(strict_types=1);

namespace App\Actions\TableBooking;

use App\Actions\TableBooking\Concerns\DeletesTableSlots;
use App\Booking\SlotDeleteResult;
use App\Support\IstDate;
use Carbon\CarbonImmutable;

/**
 * Deletes several table slots of one date; the repeating ones on that date or
 * every week. Slots with a live booking still to come stay, and an id that is
 * not one of the store's slots of that date is left out.
 */
final class DeleteTableSlotsAction
{
    use DeletesTableSlots;

    /** @param  list<int>  $slotIds */
    public function handle(int $sellerId, array $slotIds, CarbonImmutable $day, bool $everyWeek): SlotDeleteResult
    {
        return $this->locked($sellerId, function () use ($sellerId, $slotIds, $day, $everyWeek): SlotDeleteResult {
            $slots = $day < IstDate::today() ? collect() : $this->resolver->on($sellerId, $day)->whereIn('id', $slotIds);

            return $this->deleteSlots($sellerId, [$day->format('Y-m-d') => $slots], $everyWeek);
        });
    }
}
