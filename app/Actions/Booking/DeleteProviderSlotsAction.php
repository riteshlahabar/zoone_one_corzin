<?php

declare(strict_types=1);

namespace App\Actions\Booking;

use App\Actions\Booking\Concerns\DeletesProviderSlots;
use App\Booking\SlotDeleteResult;
use App\Support\IstDate;
use Carbon\CarbonImmutable;

/**
 * Deletes several slots of one date; the repeating ones on that date or every
 * week. Slots with a live booking stay, and an id that is not one of the
 * provider's slots of that date is left out.
 */
final class DeleteProviderSlotsAction
{
    use DeletesProviderSlots;

    /** @param  list<int>  $slotIds */
    public function handle(int $sellerId, array $slotIds, CarbonImmutable $day, bool $everyWeek): SlotDeleteResult
    {
        return $this->locked($sellerId, function () use ($sellerId, $slotIds, $day, $everyWeek): SlotDeleteResult {
            $slots = $day < IstDate::today() ? collect() : $this->resolver->on($sellerId, $day)->whereIn('id', $slotIds);

            return $this->deleteSlots($sellerId, [$day->format('Y-m-d') => $slots], $everyWeek);
        });
    }
}
