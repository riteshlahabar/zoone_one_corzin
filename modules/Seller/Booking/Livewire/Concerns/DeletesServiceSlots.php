<?php

declare(strict_types=1);

namespace Modules\Seller\Booking\Livewire\Concerns;

use App\Actions\Booking\Data\SlotPlan;
use App\Actions\Booking\DeleteProviderSlotsAction;
use App\Actions\Booking\DeleteProviderSlotsByDateAction;
use App\Booking\SlotDateRange;
use App\Booking\SlotDeleteResult;
use Modules\Seller\Shell\Concerns\DeletesManySlots;

/** "Delete selected" and "Delete by dates" for the service slots of the open store. */
trait DeletesServiceSlots
{
    use DeletesManySlots;

    private function deleteSlotsOfDay(array $ids, bool $everyWeek): SlotDeleteResult
    {
        return app(DeleteProviderSlotsAction::class)->handle($this->sellerId(), $ids, $this->selectedDay(), $everyWeek);
    }

    private function deleteSlotsOfDates(SlotDateRange $dates): SlotDeleteResult
    {
        return app(DeleteProviderSlotsByDateAction::class)->handle($this->sellerId(), $dates);
    }

    private function slotDateLimits(): array
    {
        return [SlotPlan::MAX_DAYS, SlotPlan::MAX_AHEAD_DAYS];
    }
}
