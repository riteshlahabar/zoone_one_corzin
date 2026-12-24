<?php

declare(strict_types=1);

namespace Modules\Customer\TableBooking\Livewire;

use App\Actions\TableBooking\Data\PlaceTableBookingData;
use App\Actions\TableBooking\PlaceTableBookingAction;
use App\Actions\TableBooking\SaveDiningTableAction;
use App\Enums\TableBookingStatus;
use App\Exceptions\TableBookingRefusedException;
use App\Models\Seller;
use App\Support\IstDate;
use App\TableBooking\TableBookingDoor;
use App\TableBooking\TableChooser;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Modules\Customer\Payment\Livewire\Concerns\TakesPayment;

/**
 * `/stores/{id}/table` — book a table at a restaurant, table only or with
 * food ordered now, as the chosen time's slot offers (FollowsTheSlotOptions).
 * The customer picks the table itself, of those free then (PicksATable).
 * `?food=cart` (the basket's "Book a table") starts with food and this
 * store's ticked basket dishes. A guest may fill it in; Book
 * then holds the choices through sign-in (HoldsChoicesThroughSignIn). The
 * store is looked up through TableBookingDoor on every request: one that is
 * not listed, not a restaurant or not taking table bookings is a 404.
 */
#[Layout('customer::layouts.app')]
final class BookTable extends Component
{
    use Concerns\FollowsTheSlotOptions;
    use Concerns\HoldsChoicesThroughSignIn;
    use Concerns\OrdersFood;
    use Concerns\PicksATable;
    use Concerns\PicksATime {
        pickTime as private pickListedTime;
    }
    use TakesPayment;

    #[Locked]
    public int $storeId;

    public string $guests = '2';

    public string $contactName = '';

    public string $contactPhone = '';

    public string $note = '';

    public function mount(int $id): void
    {
        $this->storeId = $id;
        $this->store();
        $this->date = IstDate::today()->format('Y-m-d');
        $this->contactName = (string) Auth::user()?->name;
        $this->contactPhone = (string) Auth::user()?->phone;

        if (! $this->fillKeptChoices() && request()->query('food') === 'cart') {
            $this->fillFromCart($id);
        }
    }

    public function updatedGuests(): void
    {
        $this->time = '';
        $this->resetValidation(['guests', 'time']);
    }

    public function pickTime(string $time): void
    {
        $this->pickListedTime($time);
        $this->fitOrderToTime();
        $this->resetValidation(['order', 'table']);
    }

    public function book(PlaceTableBookingAction $place): void
    {
        // Already booked: its payment is open on this page.
        if ($this->payReference !== null) {
            return;
        }

        if (Auth::guest()) {
            $this->holdForSignIn();

            return;
        }

        $this->validateAndFocus([
            ...$this->choiceRules(),
            'contactName' => ['required', 'string', 'max:80'],
            'contactPhone' => ['required', 'string', 'regex:/^[6-9][0-9]{9}$/D'],
            'note' => ['nullable', 'string', 'max:300'],
        ], $this->choiceMessages() + [
            'contactName.required' => 'Enter the name for the booking.',
            'contactName.max' => 'Keep the name to 80 characters or fewer.',
            'contactPhone.required' => 'Enter a mobile number the restaurant can call.',
            'contactPhone.regex' => 'Enter a 10-digit mobile number starting with 6, 7, 8 or 9.',
            'note.max' => 'Keep the note to 300 characters or fewer.',
        ]);

        try {
            $booking = $place->handle(new PlaceTableBookingData(
                (int) Auth::id(), $this->storeId, $this->startsAt(), (int) $this->guests, (int) $this->table,
                $this->contactName, $this->contactPhone, $this->note,
                $this->withFood(), $this->withFood() ? $this->plates : [], $this->cartItemIds, $this->tableTitle,
            ));
        } catch (TableBookingRefusedException $e) {
            $this->refuse($e);

            return;
        }

        if ($booking->status === TableBookingStatus::PendingPayment) {
            $this->openPayment((string) $booking->reference);

            return;
        }

        session()->flash('table_booking_done', 'Your request was sent. The restaurant will accept or reject it; you see the answer here.');
        $this->redirectRoute('customer.table.show', ['id' => $booking->id], navigate: true);
    }

    public function render(): View
    {
        $store = $this->store();
        $guests = filter_var($this->guests, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => SaveDiningTableAction::MAX_SEATS]]);
        $availability = $guests === false ? null : $this->availability($this->storeId, $guests);
        $time = $availability?->times[$this->time] ?? null;
        $chosen = $this->chosenTable($time, (int) $guests);
        $offered = $this->offeredOptions($availability);
        $shown = $this->shownOrder($offered);

        return view('customer::table-booking.book', [
            'store' => $store,
            'availability' => $availability,
            'maxGuests' => SaveDiningTableAction::MAX_SEATS,
            'chosenTime' => $time,
            'chosenTable' => $chosen,
            'tableChoices' => $time === null ? collect() : app(TableChooser::class)->at($this->storeId, $time, (int) $guests),
            'offered' => $offered,
            'shownOrder' => $shown,
            ...$this->foodView($shown === self::WITH_FOOD ? $this->menu() : collect(), $chosen),
            ...$this->dateLimits(),
        ])->title('Book a table · '.$store->store_name);
    }

    /** @return array<string, mixed> what a guest's Book checks too: food, guests, date, time and table */
    private function choiceRules(): array
    {
        return [
            ...$this->foodRules(),
            'guests' => ['bail', 'required', 'integer', 'between:1,'.SaveDiningTableAction::MAX_SEATS],
            ...$this->timeRules(),
            ...$this->tableRules(),
        ];
    }

    /** @return array<string, string> */
    private function choiceMessages(): array
    {
        return $this->foodMessages() + $this->timeMessages() + $this->tableMessages() + [
            'guests.required' => 'Enter the number of guests.',
            'guests.integer' => 'Enter the number of guests as a whole number.',
            'guests.between' => 'Enter between 1 and '.SaveDiningTableAction::MAX_SEATS.' guests.',
        ];
    }

    /**
     * A refused option is changed to one the time offers, and a refused table
     * is let go, so the form shows what can be booked. The rest stays filled in.
     */
    private function refuse(TableBookingRefusedException $e): void
    {
        if ($e->field === 'order') {
            $this->fitOrderToTime();
        }

        if ($e->field === 'table') {
            $this->table = '';
        }

        $this->showRefusal($e);
    }

    private function store(): Seller
    {
        return app(TableBookingDoor::class)->openStore($this->storeId) ?? abort(404);
    }
}
