<?php

declare(strict_types=1);

namespace Modules\Customer\TableBooking\Livewire\Concerns;

use App\Exceptions\TableBookingRefusedException;
use App\Models\DiningTable;
use App\TableBooking\TableAvailability;
use App\TableBooking\TableChooser;
use App\TableBooking\TableDish;
use App\TableBooking\TableFoodOrder;
use App\TableBooking\TableSlotOptions;
use Modules\Customer\Shell\SignIn\PendingBooking;
use Modules\Customer\Shell\SignIn\ReturnAfterSignIn;
use Modules\Customer\TableBooking\Support\KeptTableChoices;

/**
 * A guest's Book: the choices are checked as a booking would check them, held
 * for 45 minutes through sign-in (PendingBooking), and the guest is sent to
 * sign in. ContinueHeldTable checks them again afterwards and this form is
 * filled from KeptTableChoices. Nothing is booked or paid until the customer
 * presses the button.
 */
trait HoldsChoicesThroughSignIn
{
    private function holdForSignIn(): void
    {
        $this->validateAndFocus($this->choiceRules(), $this->choiceMessages());

        try {
            [$table, $dishes] = $this->bookableChoice();
        } catch (TableBookingRefusedException $e) {
            $this->refuse($e);

            return;
        }

        $plates = $names = [];

        foreach ($dishes as $dish) {
            $plates[(int) $dish->item->id] = $dish->quantity;
            $names[(int) $dish->item->id] = $dish->name();
        }

        app(ReturnAfterSignIn::class)->remember(route('customer.table.book', ['id' => $this->storeId]));
        app(PendingBooking::class)->rememberTable(
            $this->storeId, $this->date, $this->time, (int) $this->guests, (int) $table->id, $table->title(), $this->withFood(), $plates, $names,
        );

        $this->redirectRoute('customer.login', navigate: true);
    }

    /**
     * The time is free for this party and so is the table, the slot offers the
     * option chosen and every dish is on the menu now.
     *
     * @return array{0: DiningTable, 1: list<TableDish>}
     */
    private function bookableChoice(): array
    {
        $day = $this->availability($this->storeId, (int) $this->guests)
            ?? throw new TableBookingRefusedException('Choose a valid date from the calendar.', 'date');

        if ($day->notice !== null) {
            throw new TableBookingRefusedException($day->notice, $day->field);
        }

        if (! isset($day->times[$this->time])) {
            throw new TableBookingRefusedException(TableAvailability::TAKEN, 'time');
        }

        $table = app(TableChooser::class)->choose($this->storeId, (int) $this->table, $day->times[$this->time], (int) $this->guests, $this->tableTitle);
        TableSlotOptions::assertOffered($day->times[$this->time], $this->withFood(), 'order', TableSlotOptions::CHOOSE_AGAIN);

        return [$table, $this->withFood() ? app(TableFoodOrder::class)->pick($this->storeId, $this->plates) : []];
    }

    /** Back from sign-in: the choices ContinueHeldTable checked, and why any of them changed. */
    private function fillKeptChoices(): bool
    {
        $kept = app(KeptTableChoices::class)->for($this->storeId);

        if ($kept === null) {
            return false;
        }

        $this->date = $kept['date'];
        $this->time = $kept['time'];
        $this->guests = (string) $kept['guests'];
        $this->table = $kept['table'] === null ? '' : (string) $kept['table'];
        $this->tableTitle = $kept['tableTitle'];
        $this->order = $kept['food'] ? self::WITH_FOOD : self::TABLE_ONLY;
        $this->plates = $kept['plates'];

        foreach ($kept['errors'] as $field => $message) {
            $this->addError($field, $message);
        }

        if ($kept['errors'] !== []) {
            $this->dispatch('crud-focus-invalid', field: (string) array_key_first($kept['errors']));
        }

        return true;
    }
}
