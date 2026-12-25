<?php

declare(strict_types=1);

namespace Modules\Seller\Lodging\Livewire;

use App\Actions\Lodging\AcceptLodgingBookingAction;
use App\Actions\Lodging\RejectLodgingBookingAction;
use App\Enums\BookingActor;
use App\Enums\LodgingBookingStatus;
use App\Exceptions\LodgingRefusedException;
use App\Lodging\LodgingBill;
use App\Models\LodgingBooking;
use App\Repositories\Contracts\LodgingBookingRepositoryContract;
use App\StateMachine\LodgingBookingStateMachine;
use App\Support\IstDate;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * One lodging booking, with Accept and Reject while it waits for an answer.
 * Rejecting opens a reason box first. The id is looked up inside the open
 * store on every call, so another store's booking is a 404.
 */
#[Layout('cuba.layouts.master')]
final class LodgingBookingDetail extends Component
{
    use Concerns\OpensLodgingStore;

    #[Locked]
    public int $bookingId;

    /** The reason for a rejection is being typed. */
    #[Locked]
    public bool $rejecting = false;

    public string $reason = '';

    public function mount(int $id): void
    {
        $this->bookingId = $id;
        $this->booking();
    }

    public function accept(AcceptLodgingBookingAction $accept): void
    {
        try {
            $accept->handle($this->storeId(), $this->bookingId);
        } catch (LodgingRefusedException $e) {
            $this->showRefusal($e);

            return;
        }

        $this->done('Booking accepted. The rooms are booked for these dates.');
    }

    public function askReason(): void
    {
        $this->rejecting = true;
        $this->reset('reason');
        $this->resetValidation();
    }

    public function stopAsking(): void
    {
        $this->reset('rejecting', 'reason');
        $this->resetValidation();
    }

    public function reject(RejectLodgingBookingAction $reject): void
    {
        $this->resetValidation();

        try {
            $reject->handle($this->storeId(), $this->bookingId, $this->reason);
        } catch (LodgingRefusedException $e) {
            $this->showRefusal($e);

            return;
        }

        $this->done('Booking rejected. The customer gets a full refund and the rooms are free again.');
    }

    public function render(LodgingBookingStateMachine $machine): View
    {
        $booking = $this->booking();
        $status = $booking->current_status;
        $canAccept = $machine->allows($status, LodgingBookingStatus::Confirmed, BookingActor::Provider);
        $canReject = $machine->allows($status, LodgingBookingStatus::Rejected, BookingActor::Provider);

        return view('seller-lodging::booking.detail', [
            'booking' => $booking,
            'bill' => LodgingBill::of($booking),
            'statusLabel' => $status === LodgingBookingStatus::Cancelled ? $booking->statusLabel() : $status->sellerLabel(),
            'canAccept' => $canAccept,
            'canReject' => $canReject,
            // The rooms are in the Room view only while the stay holds them, from today on.
            'roomViewDate' => $this->roomViewDate($booking),
        ])->layoutData([
            'pageTitle' => $booking->reference,
            'breadcrumbs' => [['label' => 'Lodging bookings', 'route' => 'seller.lodging.index'], ['label' => $booking->reference]],
        ]);
    }

    /** The first night of the stay still to be seen in the Room view, or null when there is none. */
    private function roomViewDate(LodgingBooking $booking): ?string
    {
        $today = IstDate::today();
        $holds = in_array($booking->current_status, [LodgingBookingStatus::Requested, LodgingBookingStatus::Confirmed], true);

        return $holds && $booking->check_out > $today ? $booking->check_in->max($today)->format('Y-m-d') : null;
    }

    /** Under the reason, or above the page when it is about the booking itself. */
    private function showRefusal(LodgingRefusedException $e): void
    {
        if ($e->field === 'reason') {
            $this->addError('reason', $e->getMessage());
            $this->dispatch('crud-focus-invalid', field: 'reason');

            return;
        }

        $this->reset('rejecting', 'reason');
        session()->now('error', $e->getMessage());
    }

    /** A full visit, so the badge in the sidebar is counted again. */
    private function done(string $message): void
    {
        session()->flash('success', $message);
        $this->redirectRoute('seller.lodging.show', ['id' => $this->bookingId], navigate: true);
    }

    private function booking(): LodgingBooking
    {
        return app(LodgingBookingRepositoryContract::class)->findForSeller($this->bookingId, $this->storeId()) ?? abort(404);
    }
}
