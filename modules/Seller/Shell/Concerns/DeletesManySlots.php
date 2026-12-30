<?php

declare(strict_types=1);

namespace Modules\Seller\Shell\Concerns;

use App\Booking\SlotDateRange;
use App\Booking\SlotDeleteResult;
use Illuminate\Support\Collection;

/**
 * Deleting many slots at once, the same on the service and the table slot
 * screen: the ticked slots of the open date, or all slots of a range of
 * dates. The screen says how its slots are deleted; the actions behind it
 * look every id up among the open store's slots, whatever the browser sends.
 */
trait DeletesManySlots
{
    /** @var list<int|string> ids ticked on the open date; strings from the checkboxes */
    public array $ticked = [];

    /** ticked or dates while that dialog is open. */
    public string $bulk = '';

    /** date or week, for the ticked slots that repeat. */
    public string $bulkScope = 'date';

    /** @var array<string, mixed> from and to, Y-m-d from the date inputs */
    public array $deleteDates = [];

    /** @param  list<int>  $ids */
    abstract private function deleteSlotsOfDay(array $ids, bool $everyWeek): SlotDeleteResult;

    abstract private function deleteSlotsOfDates(SlotDateRange $dates): SlotDeleteResult;

    /** @return array{int, int} the most days at a time and the most days ahead, as on the create form */
    abstract private function slotDateLimits(): array;

    public function askDeleteTicked(): void
    {
        $this->openBulk('ticked');
    }

    public function askDeleteDates(): void
    {
        $this->openBulk('dates');
    }

    public function closeBulk(): void
    {
        $this->reset('bulk', 'bulkScope', 'deleteDates');
        $this->resetValidation();
    }

    public function deleteTicked(): void
    {
        $result = $this->deleteSlotsOfDay($this->tickedIds(), $this->bulkScope === 'week');
        $this->clearTicks();
        $this->closeBulk();

        $result->isEmpty()
            ? session()->now('error', 'Those slots no longer exist.')
            : session()->now($result->deleted > 0 ? 'success' : 'warning', $result->message(named: true));
    }

    public function deleteByDates(): void
    {
        $this->resetValidation();
        $errors = SlotDateRange::errors($this->deleteDates, ...$this->slotDateLimits());

        if ($errors !== []) {
            foreach ($errors as $field => $message) {
                $this->addError('deleteDates.'.$field, $message);
            }

            $this->dispatch('crud-focus-invalid', field: 'deleteDates.'.array_key_first($errors));

            return;
        }

        $dates = SlotDateRange::from($this->deleteDates, ...$this->slotDateLimits());
        $result = $this->deleteSlotsOfDates($dates);
        $this->clearTicks();
        $this->closeBulk();

        session()->now(
            $result->deleted > 0 ? 'success' : 'warning',
            $dates->label().': '.($result->isEmpty() ? 'there are no slots.' : $result->message(named: false)),
        );
    }

    private function openBulk(string $bulk): void
    {
        $this->closeTask();
        $this->closeBulk();
        $this->bulk = $bulk;
    }

    private function clearTicks(): void
    {
        $this->ticked = [];
    }

    /** Drops the ticks of slots that are no longer listed. */
    private function keepTicksOf(Collection $daySlots): void
    {
        $listed = $daySlots->pluck('id')->all();
        $this->ticked = array_values(array_filter($this->ticked, fn (mixed $id): bool => in_array((int) $id, $listed, true)));
    }

    /** @return list<int> */
    private function tickedIds(): array
    {
        return array_values(array_unique(array_map(intval(...), $this->ticked)));
    }
}
