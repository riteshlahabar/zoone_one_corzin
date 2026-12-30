<?php

declare(strict_types=1);

namespace App\Actions\TableBooking\Concerns;

use App\Booking\SlotDeleteResult;
use App\Models\TableBookingSlot;
use App\Support\IstDate;
use App\TableBooking\TableSlotBookings;
use Illuminate\Support\Collection;

/**
 * The delete rule, for one table slot or for many, as for service slots: a
 * slot with a live booking still to come stays. Call it with the store
 * locked, on slots the resolver gave for that store. Bookings are read once,
 * whatever the number of slots.
 */
trait DeletesTableSlots
{
    use ChangesTableSlots;

    /**
     * @param  array<string, Collection<int, TableBookingSlot>>  $days  the slots to delete, by Y-m-d
     * @param  bool  $everyWeek  a repeating slot goes on all its dates, not only on the given one
     */
    private function deleteSlots(int $sellerId, array $days, bool $everyWeek): SlotDeleteResult
    {
        $held = $this->bookings->held($sellerId);
        $heldOn = $held->groupBy('date');
        $rows = $hidden = $kept = [];
        $bookings = 0;

        foreach ($days as $date => $slots) {
            $day = IstDate::parseDate($date);

            foreach ($slots as $slot) {
                $allDates = $everyWeek && $slot->repeats();
                $count = TableSlotBookings::countOn($allDates ? $held : $heldOn->get($date, collect()), $slot);

                if ($count > 0) {
                    $kept[] = $slot->rangeLabel();
                    $bookings += $count;
                } elseif ($allDates || (! $slot->repeats() && $slot->replaces_slot_id === null)) {
                    $rows[] = $slot->id;
                } else {
                    // The row stays, hidden, or the repeating slot would come back on this date.
                    $hidden[] = $this->rowForDate($slot, $day)->fill(['is_removed' => true]);
                }
            }
        }

        $this->write($sellerId, $rows, $hidden);

        return new SlotDeleteResult(count($rows) + count($hidden), $kept, $bookings, 'a booking');
    }

    /**
     * @param  list<int>  $rows  ids to delete
     * @param  list<TableBookingSlot>  $hidden  rows of one date to hide, new ones too
     */
    private function write(int $sellerId, array $rows, array $hidden): void
    {
        $slots = TableBookingSlot::query()->where('seller_id', $sellerId);
        [$old, $new] = collect($hidden)->partition(fn (TableBookingSlot $row): bool => $row->exists);
        $now = now();

        // The dates that replace a repeating slot go with it (foreign key).
        foreach (array_chunk($rows, 200) as $ids) {
            (clone $slots)->whereKey($ids)->delete();
        }

        foreach ($old->pluck('id')->chunk(200) as $ids) {
            (clone $slots)->whereKey($ids)->update(['is_removed' => true]);
        }

        foreach ($new->chunk(200) as $chunk) {
            TableBookingSlot::query()->insert($chunk->map(fn (TableBookingSlot $row): array => [
                ...$row->getAttributes(), 'created_at' => $now, 'updated_at' => $now,
            ])->values()->all());
        }
    }
}
