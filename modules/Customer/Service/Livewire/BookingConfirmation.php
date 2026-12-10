<?php

declare(strict_types=1);

namespace Modules\Customer\Service\Livewire;

use App\Booking\BookingChangeGate;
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

    public function render(BookingChangeGate $gate): View
    {
        $booking = $this->booking();

        return view('customer::service.booking-confirmation', [
            'booking' => $booking,
            ...$gate->forScreen($booking),
        ])->title('Booking placed · '.$booking->reference.' | ZOONE ONE');
    }
}
