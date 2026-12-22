<?php

declare(strict_types=1);

namespace Modules\Seller\TableBooking\Livewire;

use App\Actions\TableBooking\AcceptTableBookingAction;
use App\Actions\TableBooking\CancelTableBookingAsStaffAction;
use App\Actions\TableBooking\RecordTableVisitAction;
use App\Actions\TableBooking\RejectTableBookingAction;
use App\Enums\BookingActor;
use App\Enums\TableBookingStatus;
use App\Exceptions\TableBookingRefusedException;
use App\Models\TableBooking;
use App\Repositories\Contracts\TableBookingRepositoryContract;
use App\StateMachine\TableBookingStateMachine;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * One table booking and what the restaurant may do with it now. Rejecting and
 * cancelling open a reason box first. The id is looked up inside the open
 * store on every call, so another store's booking is a 404.
 */
#[Layout('cuba.layouts.master')]
final class TableBookingDetail extends Component
{
    use Concerns\OpensFoodStore;

    /** The moves that ask for a reason. */
    private const WITH_REASON = [TableBookingStatus::Rejected, TableBookingStatus::Cancelled];

    #[Locked]
    public int $bookingId;

    /** The move whose reason is being typed: rejected or cancelled. */
    #[Locked]
    public string $asking = '';

    public string $reason = '';

    public function mount(int $id): void
    {
        $this->bookingId = $id;
        $this->booking();
    }

    public function move(string $target): void
    {
        $status = TableBookingStatus::tryFrom($target);
        $booking = $this->booking();

        if ($status === null) {
            return;
        }

        if (in_array($status, self::WITH_REASON, true) && $this->asking !== $status->value) {
            $this->asking = $status->value;
            $this->reset('reason');
            $this->resetValidation();

            return;
        }

        $this->resetValidation();

        try {
            match ($status) {
                TableBookingStatus::Confirmed => app(AcceptTableBookingAction::class)->handle($booking),
                TableBookingStatus::Rejected => app(RejectTableBookingAction::class)->handle($booking, $this->reason),
                TableBookingStatus::Cancelled => app(CancelTableBookingAsStaffAction::class)->handle($booking, BookingActor::Provider, $this->reason),
                default => app(RecordTableVisitAction::class)->handle($booking, $status),
            };
        } catch (TableBookingRefusedException $e) {
            if ($e->field === 'reason') {
                $this->addError('reason', $e->getMessage());
                $this->dispatch('crud-focus-invalid', field: 'reason');
            } else {
                session()->now('error', $e->getMessage());
            }

            return;
        }

        session()->flash('success', 'Booking moved to “'.$status->label().'”.');
        // A full visit, so the badge in the sidebar is counted again.
        $this->redirectRoute('seller.table-booking.show', ['id' => $this->bookingId], navigate: true);
    }

    public function stopAsking(): void
    {
        $this->reset('asking', 'reason');
        $this->resetValidation();
    }

    public function render(): View
    {
        $booking = $this->booking();
        $machine = app(TableBookingStateMachine::class);
        $visits = app(RecordTableVisitAction::class);
        $moves = [];

        foreach (TableBookingStatus::cases() as $target) {
            if ($machine->allows($booking->current_status, $target, BookingActor::Provider)) {
                $moves[] = [
                    'status' => $target,
                    'held' => in_array($target, RecordTableVisitAction::RESULTS, true) ? $visits->tooEarly($booking, $target) : null,
                ];
            }
        }

        return view('seller-tablebooking::detail', ['booking' => $booking, 'moves' => $moves])->layoutData([
            'pageTitle' => $booking->reference,
            'breadcrumbs' => [['label' => 'Table bookings', 'route' => 'seller.table-booking.index'], ['label' => $booking->reference]],
        ]);
    }

    private function booking(): TableBooking
    {
        return app(TableBookingRepositoryContract::class)->findForSeller($this->bookingId, $this->storeId()) ?? abort(404);
    }
}
