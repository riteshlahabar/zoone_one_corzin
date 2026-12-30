<?php

declare(strict_types=1);

namespace Modules\Seller\TableBooking\Livewire\Concerns;

use App\Actions\TableBooking\Data\TableSlotPlan;
use App\Actions\TableBooking\DeleteTableSlotsAction;
use App\Actions\TableBooking\DeleteTableSlotsByDateAction;
use App\Booking\SlotDateRange;
use App\Booking\SlotDeleteResult;
use Modules\Seller\Shell\Concerns\DeletesManySlots;

/** "Delete selected" and "Delete by dates" for the table slots of the open store. */
trait DeletesTableSlots
{
    use DeletesManySlots;

    private function deleteSlotsOfDay(array $ids, bool $everyWeek): SlotDeleteResult
    {
        return app(DeleteTableSlotsAction::class)->handle($this->storeId(), $ids, $this->selectedDay(), $everyWeek);
    }

    private function deleteSlotsOfDates(SlotDateRange $dates): SlotDeleteResult
    {
        return app(DeleteTableSlotsByDateAction::class)->handle($this->storeId(), $dates);
    }

    private function slotDateLimits(): array
    {
        return [TableSlotPlan::MAX_DAYS, TableSlotPlan::MAX_AHEAD_DAYS];
    }
}
