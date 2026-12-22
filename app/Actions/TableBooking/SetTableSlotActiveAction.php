<?php

declare(strict_types=1);

namespace App\Actions\TableBooking;

use App\Actions\TableBooking\Concerns\ChangesTableSlots;
use App\Models\TableBookingSlot;
use Carbon\CarbonImmutable;

/**
 * Switches one table slot on or off for new bookings; placed bookings stay.
 * Every week off takes the dates changed on their own with it, so none is
 * left open by surprise. Every week on leaves such dates as they are.
 */
final class SetTableSlotActiveAction
{
    use ChangesTableSlots;

    public function handle(int $sellerId, int $slotId, CarbonImmutable $day, bool $everyWeek, bool $active): void
    {
        $this->change($sellerId, $slotId, $day, function (TableBookingSlot $slot) use ($day, $everyWeek, $active): void {
            $everyWeek = $everyWeek && $slot->repeats();
            $row = $everyWeek ? $slot : $this->rowForDate($slot, $day);
            $row->fill(['is_active' => $active])->save();

            if ($everyWeek && ! $active) {
                TableBookingSlot::query()->where('seller_id', $slot->seller_id)
                    ->where('replaces_slot_id', $slot->id)->update(['is_active' => false]);
            }
        });
    }
}
