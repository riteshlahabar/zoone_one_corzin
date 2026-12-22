<?php

declare(strict_types=1);

namespace Modules\Seller\Booking\Livewire\Concerns;

use App\Actions\Booking\AddProviderSlotAction;
use App\Exceptions\BookingBlockedException;

/** "Add slot" on the list of the selected date: one more slot, that date only. */
trait AddsDaySlot
{
    public bool $adding = false;

    /** @var array<string, mixed> time, minutes, capacity */
    public array $newSlot = [];

    public function startAdding(): void
    {
        $this->closeTask();
        $this->adding = true;
        $this->newSlot = ['time' => '', 'minutes' => $this->form['interval'] ?? 60, 'capacity' => $this->form['capacity'] ?? 1];
    }

    public function stopAdding(): void
    {
        $this->reset('adding', 'newSlot');
        $this->resetValidation();
    }

    public function addSlot(AddProviderSlotAction $add): void
    {
        $this->resetValidation();
        // Whatever the browser sends, the action is given plain text and checks it.
        $value = fn (string $key): string => is_scalar($this->newSlot[$key] ?? null) ? (string) $this->newSlot[$key] : '';

        try {
            $add->handle($this->sellerId(), $this->selectedDay(), $value('time'), $value('minutes'), $value('capacity'));
        } catch (BookingBlockedException $e) {
            $this->addError('newSlot.'.$e->field, $e->getMessage());
            $this->dispatch('crud-focus-invalid', field: 'newSlot.'.$e->field);

            return;
        }

        $this->stopAdding();
        session()->now('success', 'Slot added.');
    }
}
