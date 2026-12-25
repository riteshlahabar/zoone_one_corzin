<?php

declare(strict_types=1);

namespace Modules\Customer\Lodging\Livewire;

use App\Actions\Lodging\CancelLodgingBookingAction;
use App\Enums\LodgingBookingStatus;
use App\Exceptions\LodgingRefusedException;
use App\Lodging\LodgingBill;
use App\Lodging\LodgingCancelWindow;
use App\Models\LodgingBooking;
use App\Repositories\Contracts\LodgingBookingRepositoryContract;
use App\Support\IstDate;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * `/lodging-bookings/{id}` — one of the customer's own stays: its status, its
 * payment, and cancelling it while the lodge's cancel window is open. Another
 * customer's id is a 404 on every request.
 */
#[Layout('customer::layouts.app')]
final class LodgingBookingPage extends Component
{
    #[Locked]
    public int $bookingId;

    #[Locked]
    public ?string $done = null;

    /** Why the payment was not completed. Kept here: this page refreshes itself, and a flash lasts one request. */
    #[Locked]
    public ?string $problem = null;

    public function mount(int $id): void
    {
        $this->bookingId = $id;
        $this->booking();
        $this->done = session('lodging_booking_done');
        $this->problem = session('error');
    }

    public function cancel(CancelLodgingBookingAction $cancel): void
    {
        $this->resetValidation();
        $this->done = null;

        try {
            $cancel->handle((int) Auth::id(), $this->bookingId);
        } catch (LodgingRefusedException $e) {
            $this->addError('cancel', $e->getMessage());

            return;
        }

        $this->problem = null;
        $this->done = 'Your booking was cancelled. '.LodgingBill::of($this->booking())->forCustomer();
    }

    public function render(LodgingCancelWindow $window): View
    {
        $booking = $this->booking();

        return view('customer::lodging.show', [
            'booking' => $booking,
            'bill' => LodgingBill::of($booking),
            'cancelNotice' => $window->notice($booking),
            // Only an accepted stay still to come says why it cannot be cancelled.
            'tooLate' => $booking->status === LodgingBookingStatus::Confirmed && $booking->arrives_at > IstDate::now()
                ? $window->refusal($booking)
                : null,
        ])->title('Room booking · '.$booking->reference);
    }

    private function booking(): LodgingBooking
    {
        return app(LodgingBookingRepositoryContract::class)->findForCustomer($this->bookingId, (int) Auth::id()) ?? abort(404);
    }
}
