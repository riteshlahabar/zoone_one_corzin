<?php

declare(strict_types=1);

namespace App\Actions\Booking;

use App\Actions\Booking\Concerns\DeletesProviderSlots;
use App\Models\ProviderSlot;
use Carbon\CarbonImmutable;

/**
 * Deletes one slot, on one date or every week. Refused while a live booking
 * stands on it: the provider switches it off instead.
 */
final class DeleteProviderSlotAction
{
    use DeletesProviderSlots;

    public function handle(int $sellerId, int $slotId, CarbonImmutable $day, bool $everyWeek): void
    {
        $this->change($sellerId, $slotId, $day, function (ProviderSlot $slot) use ($sellerId, $day, $everyWeek): void {
            $result = $this->deleteSlots($sellerId, [$day->format('Y-m-d') => collect([$slot])], $everyWeek);

            $this->refuseBooked($result->bookings, 'Switch it off instead: no new bookings, and these stay.');
        });
    }
}
