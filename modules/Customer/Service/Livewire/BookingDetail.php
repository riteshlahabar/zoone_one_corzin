<?php

declare(strict_types=1);

namespace Modules\Customer\Service\Livewire;

use App\Actions\Booking\AnswerBookingProposalAction;
use App\Booking\BookingChangeGate;
use App\Booking\BookingPaymentPosition;
use App\Exceptions\BookingBlockedException;
use App\Exceptions\BookingTransitionDeniedException;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Component;

/** `/bookings/{id}…` — read-only view of one of the customer's own bookings. */
#[Layout('customer::layouts.app')]
#[On('purchase-reviewed')]
final class BookingDetail extends Component
{
    use Concerns\ResolvesCustomerBooking;

    public function mount(int $id): void
    {
        $this->bookingId = $id;
        $this->booking();
    }

    /** @var array{type: string, text: string}|null */
    public ?array $answer = null;

    /** The customer accepts or declines the provider's proposal or quotation (decision #56). */
    public function answerProposal(string $choice, AnswerBookingProposalAction $action): void
    {
        $hadPrice = $this->booking()->proposedPrice() !== null;

        try {
            $booking = $choice === 'accept' ? $action->accept($this->booking()) : $action->decline($this->booking());
            $payment = BookingPaymentPosition::of($booking);
            $this->answer = ['type' => 'ok', 'text' => match (true) {
                $choice !== 'accept' => 'Declined. The booking is cancelled. '.$payment->afterCancelling(),
                $hadPrice && $payment->priceIsFixed() => 'Accepted. Your booking is confirmed. '.$payment->priceKept(),
                default => 'Accepted. Your booking is confirmed with the new details.',
            }];
        } catch (BookingBlockedException|BookingTransitionDeniedException $e) {
            $this->answer = ['type' => 'error', 'text' => $e->getMessage()];
        }
    }

    public function render(BookingChangeGate $gate): View
    {
        $booking = $this->booking();

        return view('customer::service.booking-detail', [
            'booking' => $booking,
            'payment' => BookingPaymentPosition::of($booking),
            ...$gate->forScreen($booking),
        ])->title('Booking details · '.$booking->reference);
    }
}
