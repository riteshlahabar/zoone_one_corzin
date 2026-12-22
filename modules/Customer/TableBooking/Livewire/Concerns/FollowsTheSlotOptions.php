<?php

declare(strict_types=1);

namespace Modules\Customer\TableBooking\Livewire\Concerns;

use App\TableBooking\TableAvailability;
use App\TableBooking\TableSlotOptions;

/**
 * Only what the restaurant ticked on the chosen time's slot is offered: Table
 * only, Table + order food now, or both. Picking a time whose slot offers
 * one option makes that option the customer's; with both, their own choice
 * stays. PlaceTableBookingAction refuses an option the slot does not offer.
 */
trait FollowsTheSlotOptions
{
    /**
     * The chosen time's options; before a time is chosen, any free time's on the
     * date; with no free time listed, both (nothing can be booked anyway).
     *
     * @return non-empty-list<string>
     */
    private function offeredOptions(?TableAvailability $availability): array
    {
        $times = $availability?->notice === null ? ($availability->times ?? []) : [];
        $slots = isset($times[$this->time]) ? [$times[$this->time]['slot']] : array_column($times, 'slot');
        $offered = TableSlotOptions::offeredBy($slots);

        return $offered === [] ? array_keys(TableSlotOptions::LABELS) : $offered;
    }

    /** What the form shows as chosen: the customer's choice while it is offered. */
    private function shownOrder(array $offered): string
    {
        return in_array($this->order, $offered, true) ? $this->order : $offered[0];
    }

    /** After a time is picked or refused: an option its slot does not offer gives way to one it does. */
    private function fitOrderToTime(): void
    {
        $availability = $this->availability($this->storeId, (int) $this->guests);

        if ($availability?->notice === null && isset($availability->times[$this->time])) {
            $this->order = $this->shownOrder($this->offeredOptions($availability));
        }
    }
}
