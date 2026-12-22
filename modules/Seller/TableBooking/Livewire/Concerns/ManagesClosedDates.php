<?php

declare(strict_types=1);

namespace Modules\Seller\TableBooking\Livewire\Concerns;

use App\Actions\TableBooking\AddTableBookingClosureAction;
use App\Actions\TableBooking\RemoveTableBookingClosureAction;
use App\Support\IstDate;

/**
 * The closed dates card of the settings screen. Each date saves on its own,
 * without the form above it; removal matches the id with the open store.
 */
trait ManagesClosedDates
{
    /** Y-m-d from the date input. */
    public string $closedOn = '';

    public string $closedNote = '';

    public function addClosedDate(AddTableBookingClosureAction $add): void
    {
        $this->validateAndFocus([
            'closedOn' => ['bail', 'required', 'date_format:Y-m-d', 'after_or_equal:'.IstDate::today()->format('Y-m-d')],
            'closedNote' => ['nullable', 'string', 'max:100'],
        ], [
            'closedOn.required' => 'Pick the date you take no table bookings.',
            'closedOn.date_format' => 'Pick a valid date from the calendar.',
            'closedOn.after_or_equal' => 'A closed date must be today or later.',
            'closedNote.max' => 'Keep the note to 100 characters or fewer.',
        ]);

        $closure = $add->handle($this->storeId(), IstDate::parseDate($this->closedOn) ?? IstDate::today(), $this->closedNote);
        $this->reset('closedOn', 'closedNote');
        session()->now('success', 'No new table bookings on '.IstDate::date($closure->closed_on).'. Bookings already made for that date stay.');
    }

    public function removeClosedDate(int $id, RemoveTableBookingClosureAction $remove): void
    {
        if ($remove->handle($this->storeId(), $id)) {
            session()->now('success', 'The date is open for table bookings again.');
        }
    }
}
