<?php

declare(strict_types=1);

namespace Modules\Customer\Service\Livewire;

use App\StateMachine\BookingStateMachine;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

/** `/bookings/{id}…` — read-only view of one of the customer's own bookings. */
#[Layout('customer::layouts.app')]
final class BookingConfirmation extends Component
{
    use Concerns\ResolvesCustomerBooking;

    public function mount(int $id): void
    {
        $this->bookingId = $id;
        $this->booking();
    }

    public function render(BookingStateMachine $machine): View
    {
        $booking = $this->booking();

        return view('customer::service.booking-confirmation', [
            'booking' => $booking,
            'canCancel' => $machine->customerCanCancel($booking->status),
            'canReschedule' => $machine->customerCanReschedule($booking->status),
        ])->title('Booking placed · '.$booking->reference.' | ZOONE ONE');
    }
}
