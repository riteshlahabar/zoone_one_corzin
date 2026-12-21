<?php

declare(strict_types=1);

namespace Modules\Customer\TableBooking\Livewire;

use App\Actions\TableBooking\CancelTableBookingAction;
use App\Actions\TableBooking\ChangeTableBookingTimeAction;
use App\Enums\TableBookingStatus;
use App\Exceptions\TableBookingRefusedException;
use App\Models\TableBooking;
use App\Repositories\Contracts\TableBookingRepositoryContract;
use App\Repositories\Contracts\TableBookingSetupRepositoryContract;
use App\TableBooking\TableBookingCutoff;
use App\TableBooking\TableBookingDoor;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * `/table-bookings/{id}` — one of the customer's own table bookings: its
 * status, a new time, or cancelling it. Another customer's id is a 404 on
 * every request.
 */
#[Layout('customer::layouts.app')]
final class TableBookingPage extends Component
{
    use Concerns\PicksATime;

    #[Locked]
    public int $bookingId;

    #[Locked]
    public bool $changing = false;

    #[Locked]
    public ?string $done = null;

    public function mount(int $id): void
    {
        $this->bookingId = $id;
        $this->booking();
        $this->done = session('table_booking_done');
    }

    public function startChanging(): void
    {
        $this->changing = true;
        $this->done = null;
        $this->date = $this->booking()->starts_at->format('Y-m-d');
        $this->time = '';
        $this->resetValidation();
    }

    public function stopChanging(): void
    {
        $this->changing = false;
        $this->resetValidation();
    }

    public function changeTime(ChangeTableBookingTimeAction $change): void
    {
        $this->validateAndFocus($this->timeRules(), $this->timeMessages());

        try {
            $booking = $change->handle($this->booking(), $this->startsAt());
        } catch (TableBookingRefusedException $e) {
            $this->showRefusal($e);

            return;
        }

        $this->changing = false;
        $this->done = $booking->status === TableBookingStatus::Confirmed
            ? 'Your booking was moved to the new time.'
            : 'The new time was sent to the restaurant. It has to accept the booking again.';
    }

    public function cancel(CancelTableBookingAction $cancel): void
    {
        $this->resetValidation();

        try {
            $cancel->handle($this->booking());
            $this->changing = false;
            $this->done = 'Your booking was cancelled.';
        } catch (TableBookingRefusedException $e) {
            $this->done = null;
            $this->addError('cancel', $e->getMessage());
        }
    }

    public function render(TableBookingCutoff $cutoff, TableBookingDoor $door, TableBookingSetupRepositoryContract $setup): View
    {
        $booking = $this->booking();
        $sellerId = (int) $booking->seller_id;
        $changeRefusal = $cutoff->changeRefusal($booking);
        $canChange = $changeRefusal === null && $door->openStore($sellerId) !== null;

        return view('customer::table-booking.show', [
            'booking' => $booking,
            'canCancel' => $cutoff->cancelRefusal($booking) === null,
            'canChange' => $canChange,
            // Only a live booking says why it cannot be changed; a finished one has nothing to change.
            'tooLate' => in_array($booking->current_status, [TableBookingStatus::Requested, TableBookingStatus::Confirmed], true) ? $changeRefusal : null,
            'asksAgain' => ! $setup->settings($sellerId)->autoConfirm,
            'availability' => $this->changing && $canChange
                ? $this->availability($sellerId, $booking->guests, (int) $booking->id)
                : null,
            ...$this->dateLimits(),
        ])->title('Table booking · '.$booking->reference);
    }

    private function booking(): TableBooking
    {
        return app(TableBookingRepositoryContract::class)->findForCustomer($this->bookingId, (int) Auth::id()) ?? abort(404);
    }
}
