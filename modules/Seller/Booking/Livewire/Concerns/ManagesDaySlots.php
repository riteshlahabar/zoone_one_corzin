<?php

declare(strict_types=1);

namespace Modules\Seller\Booking\Livewire\Concerns;

use App\Actions\Booking\DeleteProviderSlotAction;
use App\Actions\Booking\SetProviderSlotActiveAction;
use App\Actions\Booking\UpdateProviderSlotAction;
use App\Booking\SlotResolver;
use App\Exceptions\BookingBlockedException;
use App\Models\ProviderSlot;

/**
 * Edit, delete and on/off for the slots of the selected date. A repeating
 * slot always asks: this date only, or every week. The actions look the id up
 * among the current store's slots, whatever the browser sends.
 */
trait ManagesDaySlots
{
    /** edit, delete or toggle while the dialog is open. */
    public string $task = '';

    public ?int $slotId = null;

    /** date or week; only a repeating slot offers the choice. */
    public string $scope = 'date';

    public string $editTime = '';

    public int|string|null $editCapacity = 1;

    public function ask(string $task, int $id): void
    {
        $slot = $this->daySlot($id);

        if ($slot === null || ! in_array($task, ['edit', 'delete', 'toggle'], true)) {
            $this->closeTask();

            return;
        }

        $this->resetValidation();
        $this->slotId = $id;
        $this->task = $task;
        $this->scope = 'date';
        $this->editTime = $slot->startLabel();
        $this->editCapacity = $slot->capacity;

        // Nothing to choose: one date, switched at once.
        if ($task === 'toggle' && ! $slot->repeats()) {
            $this->applyTask();
        }
    }

    public function applyTask(): void
    {
        $slot = $this->slotId === null ? null : $this->daySlot($this->slotId);

        if ($slot === null) {
            $this->closeTask();
            session()->now('error', 'That slot no longer exists.');

            return;
        }

        $this->resetValidation();
        $everyWeek = $this->scope === 'week' && $slot->repeats();
        $args = [$this->sellerId(), (int) $slot->id, $this->selectedDay(), $everyWeek];

        try {
            $done = match ($this->task) {
                'edit' => $this->saveEdit($args),
                'delete' => $this->removeSlot($args),
                'toggle' => $this->switchSlot($args, ! $slot->is_active),
                default => null,
            };
        } catch (BookingBlockedException $e) {
            $this->addError('task.'.$e->field, $e->getMessage());
            $this->dispatch('crud-focus-invalid', field: 'task.'.$e->field);

            return;
        }

        $this->closeTask();

        if ($done !== null) {
            session()->now('success', $done);
        }
    }

    public function closeTask(): void
    {
        $this->reset('task', 'slotId', 'scope', 'editTime', 'editCapacity');
        $this->resetValidation();
    }

    private function saveEdit(array $args): string
    {
        app(UpdateProviderSlotAction::class)->handle(...$args, time: $this->editTime, capacity: $this->editCapacity ?? '');

        return 'Slot saved.';
    }

    private function removeSlot(array $args): string
    {
        app(DeleteProviderSlotAction::class)->handle(...$args);

        return 'Slot deleted.';
    }

    private function switchSlot(array $args, bool $active): string
    {
        app(SetProviderSlotActiveAction::class)->handle(...$args, active: $active);

        return $active ? 'Slot is on. Customers can book it.' : 'Slot is off. Customers cannot book it; bookings already placed stay.';
    }

    private function daySlot(int $id): ?ProviderSlot
    {
        return app(SlotResolver::class)->on($this->sellerId(), $this->selectedDay())->firstWhere('id', $id);
    }
}
