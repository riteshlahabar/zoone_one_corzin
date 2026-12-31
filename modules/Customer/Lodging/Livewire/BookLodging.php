<?php

declare(strict_types=1);

namespace Modules\Customer\Lodging\Livewire;

use App\Actions\Lodging\Data\PlaceLodgingBookingData;
use App\Actions\Lodging\PlaceLodgingBookingAction;
use App\Enums\UserRole;
use App\Exceptions\LodgingRefusedException;
use App\Lodging\LodgingCancelWindow;
use App\Lodging\LodgingDoor;
use App\Lodging\PickedRooms;
use App\Lodging\RoomPicker;
use App\Models\Seller;
use App\Models\User;
use App\Repositories\Contracts\LodgingSettingRepositoryContract;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;
use Modules\Customer\Payment\Livewire\Concerns\TakesPayment;
use Modules\Customer\Shell\SignIn\ReturnAfterSignIn;

/**
 * `/stores/{id}/rooms` — book rooms at a lodge: the stay and the rooms
 * available for it, then review and pay. A guest may do all but pay; signing in
 * brings them back to the same review. The store is looked up through
 * LodgingDoor on every request: one that is not listed, not a lodge or not
 * taking bookings yet is a 404. The browser sends the choices only;
 * PlaceLodgingBookingAction reads the price and checks the rooms and the coupon
 * again.
 */
#[Layout('customer::layouts.app')]
final class BookLodging extends Component
{
    use Concerns\AppliesLodgingCoupon;
    use Concerns\ChoosesAStay;
    use Concerns\FiltersRoomTypes;
    use Concerns\PicksRooms;
    use TakesPayment;

    #[Locked]
    public int $storeId;

    /** The room type under review; empty while choosing. In the address bar, so the Back button returns to the list. */
    #[Url(as: 'room', history: true)]
    public string $roomType = '';

    public string $contactName = '';

    public string $contactPhone = '';

    public function mount(int $id): void
    {
        $this->storeId = $id;
        $this->store();
        $this->startingStay();
        $this->contactName = (string) $this->customer()?->name;
        $this->contactPhone = (string) $this->customer()?->phone;
    }

    public function search(): void
    {
        $this->change();

        if ($this->freeRooms() === null) {
            $this->focusFirstError();

            return;
        }

        $this->dispatch('lodging-rooms-shown');
    }

    /**
     * render() reviews the rooms picked, or says what is wrong with them.
     *
     * @param  ?string  $room  the one room to book, when one is asked for
     */
    public function choose(string $roomType, ?string $room = null): void
    {
        $this->resetValidation();
        $this->roomType = $roomType;
        $this->picked = $room ?? $this->picked;
    }

    /** Back to the dates and the list of available rooms. */
    public function change(): void
    {
        $this->resetValidation();
        $this->roomType = '';
    }

    public function updatedRoomType(): void
    {
        $this->resetValidation();
    }

    public function pay(PlaceLodgingBookingAction $place): void
    {
        // Already booked: its payment is open on this page.
        if ($this->payReference !== null) {
            return;
        }

        $customer = $this->customer();

        if ($customer === null) {
            $this->signInFirst();

            return;
        }

        $this->validateContact();
        $stay = $this->stay();

        // Not dates that can be booked, as when the address was changed by hand: render() shows the form with the reason.
        if ($stay === null) {
            $this->focusFirstError();

            return;
        }

        try {
            $booking = $place->handle(new PlaceLodgingBookingData(
                (int) $customer->id, $this->storeId, (int) $this->roomType, $stay->checkIn, $stay->checkOut,
                (int) $this->guests, (int) $this->rooms, $this->pickedIds(), $this->contactName, $this->contactPhone,
                $this->appliedCoupon['id'] ?? null,
            ));
        } catch (LodgingRefusedException $e) {
            $this->refuse($e);

            return;
        }

        $this->forgetCoupon();
        $this->openPayment((string) $booking->reference);
    }

    public function render(): View
    {
        $store = $this->store();
        $settings = app(LodgingSettingRepositoryContract::class)->forSeller($this->storeId);
        $chosen = $this->roomType === '' ? null : $this->chosenRooms();
        $free = $chosen === null ? $this->freeRooms() : null;

        if ($free !== null) {
            $this->dropPicksThatDoNotFit($free);
        }

        return view('customer::lodging.book', [
            'store' => $store,
            'settings' => $settings,
            'chosen' => $chosen,
            'coupon' => $chosen === null ? null : $this->couponQuote($store, $chosen),
            'offers' => $chosen === null ? null : $this->couponOffers(),
            'cancelNotice' => $chosen === null ? null : app(LodgingCancelWindow::class)->noticeBeforeBooking($chosen->found->stay, $settings),
            'free' => $free,
            'shown' => $free === null ? null : $this->shownTypes($free),
            'picks' => $this->pickedIds(),
            'signedIn' => $this->customer() !== null,
        ])->title('Book a room · '.$store->store_name);
    }

    /** The rooms under review while they can still be booked. Else the page goes back to the list and says why. */
    private function chosenRooms(): ?PickedRooms
    {
        $stay = $this->stay();

        if ($stay !== null) {
            try {
                return app(RoomPicker::class)
                    ->pick($this->storeId, (int) $this->roomType, $stay, (int) $this->guests, (int) $this->rooms, $this->pickedIds());
            } catch (LodgingRefusedException $e) {
                $this->addRefusal($e);
            }
        }

        $this->roomType = '';
        $this->focusFirstError();

        return null;
    }

    private function validateContact(): void
    {
        try {
            $this->validate([
                'contactName' => ['required', 'string', 'max:80'],
                'contactPhone' => ['required', 'string', 'regex:/^[6-9][0-9]{9}$/D'],
            ], [
                'contactName.required' => 'Enter the name for the booking.',
                'contactName.max' => 'Keep the name to 80 characters or fewer.',
                'contactPhone.required' => 'Enter a mobile number the lodge can call.',
                'contactPhone.regex' => 'Enter a 10-digit mobile number starting with 6, 7, 8 or 9.',
            ]);
        } catch (ValidationException $e) {
            $this->dispatch('crud-focus-invalid', field: (string) array_key_first($e->errors()));

            throw $e;
        }
    }

    /** What is about the stay or its rooms is put right on the list, the coupon and the payment here; the name and number typed stay filled in. */
    private function refuse(LodgingRefusedException $e): void
    {
        if (! in_array($this->addRefusal($e), ['couponCode', 'payment'], true)) {
            $this->roomType = '';
        }

        $this->focusFirstError();
    }

    /** The choices are in the address signing in returns to; the review checks them again. */
    private function signInFirst(): void
    {
        // Rooms that have gone are said before signing in, not after it.
        if ($this->chosenRooms() === null) {
            return;
        }

        app(ReturnAfterSignIn::class)->remember(route('customer.lodging.book', [
            'id' => $this->storeId, 'in' => $this->checkIn, 'out' => $this->checkOut,
            'guests' => $this->guests, 'rooms' => $this->rooms, 'room' => $this->roomType, 'picked' => $this->picked, 'type' => $this->onlyType,
        ]));

        $this->redirectRoute('customer.login', navigate: true);
    }

    /** A seller or an admin shares the session but is a guest on the storefront. */
    private function customer(): ?User
    {
        $user = Auth::user();

        return $user instanceof User && $user->role === UserRole::Customer && $user->canSignIn() ? $user : null;
    }

    private function store(): Seller
    {
        return app(LodgingDoor::class)->openStore($this->storeId) ?? abort(404);
    }
}
