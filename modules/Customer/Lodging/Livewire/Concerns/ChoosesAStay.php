<?php

declare(strict_types=1);

namespace Modules\Customer\Lodging\Livewire\Concerns;

use App\Exceptions\LodgingRefusedException;
use App\Lodging\FreeRoomFinder;
use App\Lodging\FreeRoomType;
use App\Lodging\Stay;
use App\Support\IstDate;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Livewire\Attributes\Url;

/**
 * The dates, guests and number of rooms, and what is available for them. All four
 * are in the address bar, so a refresh and signing in keep them. They are
 * checked on every request, and FreeRoomFinder decides what can be booked.
 */
trait ChoosesAStay
{
    /** Y-m-d from the date input. */
    #[Url(as: 'in')]
    public string $checkIn = '';

    #[Url(as: 'out')]
    public string $checkOut = '';

    #[Url]
    public string $guests = '2';

    #[Url]
    public string $rooms = '1';

    /** The first visit asks for tomorrow night. */
    private function startingStay(): void
    {
        if ($this->checkIn === '' && $this->checkOut === '') {
            $this->checkIn = IstDate::today()->addDay()->format('Y-m-d');
            $this->checkOut = IstDate::today()->addDays(2)->format('Y-m-d');
        }
    }

    /**
     * The room types free for the stay, or null when something typed has to be
     * corrected first: each field then has its own message.
     *
     * @return ?Collection<int, FreeRoomType>
     */
    private function freeRooms(): ?Collection
    {
        $stay = $this->stay();

        if ($stay === null) {
            return null;
        }

        try {
            return app(FreeRoomFinder::class)->forStay($this->storeId, $stay, (int) $this->guests, (int) $this->rooms);
        } catch (LodgingRefusedException $e) {
            $this->addRefusal($e);

            return null;
        }
    }

    /** Null when a date, the guests or the rooms cannot be read; each has its message then. */
    private function stay(): ?Stay
    {
        $typed = Validator::make(
            ['checkIn' => $this->checkIn, 'checkOut' => $this->checkOut, 'guests' => $this->guests, 'rooms' => $this->rooms],
            [
                'checkIn' => ['bail', 'required', 'date_format:Y-m-d'],
                'checkOut' => ['bail', 'required', 'date_format:Y-m-d'],
                'guests' => ['bail', 'required', 'integer', 'min:1'],
                'rooms' => ['bail', 'required', 'integer', 'min:1'],
            ],
            [
                'checkIn.required' => 'Choose the check-in date.',
                'checkIn.date_format' => 'Choose a valid check-in date from the calendar.',
                'checkOut.required' => 'Choose the check-out date.',
                'checkOut.date_format' => 'Choose a valid check-out date from the calendar.',
                'guests.required' => 'Enter the number of guests.',
                'guests.integer' => 'Enter the number of guests as a whole number, 1 or more.',
                'guests.min' => 'Enter the number of guests as a whole number, 1 or more.',
                'rooms.required' => 'Enter the number of rooms.',
                'rooms.integer' => 'Enter the number of rooms as a whole number, 1 or more.',
                'rooms.min' => 'Enter the number of rooms as a whole number, 1 or more.',
            ],
        );

        foreach ($typed->errors()->toArray() as $field => $messages) {
            $this->addError($field, $messages[0]);
        }

        // Dates that can be read are checked too, so every wrong field is marked at once.
        if ($typed->errors()->hasAny(['checkIn', 'checkOut'])) {
            return null;
        }

        try {
            $stay = Stay::of(IstDate::parse($this->checkIn), IstDate::parse($this->checkOut));
        } catch (LodgingRefusedException $e) {
            $this->addRefusal($e);

            return null;
        }

        return $typed->fails() ? null : $stay;
    }

    /** Shows the domain's message under its form field (`check_in` is `checkIn` here) and answers with that field. */
    private function addRefusal(LodgingRefusedException $e): string
    {
        // Every room type has its own rooms to pick from.
        $field = $e->field === 'picked' ? 'picked.'.$this->roomType : Str::camel($e->field);
        $this->addError($field, $e->getMessage());

        return $field;
    }

    /** Scrolls to the first field with a message, in the order they are on the page. */
    private function focusFirstError(): void
    {
        $picks = preg_grep('/^picked\./', $this->getErrorBag()->keys());

        foreach (['checkIn', 'checkOut', 'guests', 'rooms', 'roomType', ...$picks, 'contactName', 'contactPhone', 'couponCode', 'payment'] as $field) {
            if ($this->getErrorBag()->has($field)) {
                $this->dispatch('crud-focus-invalid', field: $field);

                return;
            }
        }
    }
}
