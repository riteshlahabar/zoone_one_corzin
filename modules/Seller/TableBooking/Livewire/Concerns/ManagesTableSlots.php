<?php

declare(strict_types=1);

namespace Modules\Seller\TableBooking\Livewire\Concerns;

use App\Actions\TableBooking\DeleteTableSlotAction;
use App\Actions\TableBooking\SetTableSlotActiveAction;
use App\Actions\TableBooking\UpdateTableSlotAction;
use App\Exceptions\TableBookingRefusedException;
use App\Models\TableBookingSlot;
use App\TableBooking\TableSlotResolver;

/**
 * Edit, delete and on/off for the slots of the selected date. A repeating
 * slot always asks: this date only, or every week. The actions look the id
 * up among the open store's slots, whatever the browser sends.
 */
trait ManagesTableSlots
{
    /** edit, delete or toggle while the dialog is open. */
    public string $task = '';

    public ?int $slotId = null;

    /** date or week; only a repeating slot offers the choice. */
    public string $scope = 'date';

    public string $editTime = '';

    public int|string|null $editTables = 1;

    /** @var list<string> TableSlotOptions values ticked in the edit dialog */
    public array $editOptions = [];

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
        $this->editTables = $slot->tables;
        $this->editOptions = $slot->bookingOptions();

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
        $args = [$this->storeId(), (int) $slot->id, $this->selectedDay(), $this->scope === 'week' && $slot->repeats()];

        try {
            $done = match ($this->task) {
                'edit' => $this->saveSlot($args),
                'delete' => $this->deleteSlot($args),
                'toggle' => $this->switchSlot($args, ! $slot->is_active),
                default => null,
            };
        } catch (TableBookingRefusedException $e) {
            $this->showRefusal($e, 'task.');

            return;
        }

        $this->closeTask();

        if ($done !== null) {
            session()->now('success', $done);
        }
    }

    public function closeTask(): void
    {
        $this->reset('task', 'slotId', 'scope', 'editTime', 'editTables', 'editOptions');
        $this->resetValidation();
    }

    private function saveSlot(array $args): string
    {
        app(UpdateTableSlotAction::class)->handle(...$args, time: $this->editTime, tables: (string) ($this->editTables ?? ''), options: $this->editOptions);

        return 'Slot saved.';
    }

    private function deleteSlot(array $args): string
    {
        app(DeleteTableSlotAction::class)->handle(...$args);

        return 'Slot deleted.';
    }

    private function switchSlot(array $args, bool $active): string
    {
        app(SetTableSlotActiveAction::class)->handle(...$args, active: $active);

        return $active ? 'Slot is on. Customers can book it.' : 'Slot is off. Customers cannot book it; bookings already made stay.';
    }

    private function daySlot(int $id): ?TableBookingSlot
    {
        return app(TableSlotResolver::class)->on($this->storeId(), $this->selectedDay())->firstWhere('id', $id);
    }
}
