<?php

declare(strict_types=1);

namespace Modules\Admin\TableBooking\Livewire;

use App\Actions\TableBooking\CancelTableBookingAsStaffAction;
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

/** One table booking for the admin, who can cancel it with a reason. */
#[Layout('cuba.layouts.master')]
final class TableBookingDetail extends Component
{
    #[Locked]
    public int $bookingId;

    public string $reason = '';

    public function mount(int $id): void
    {
        $this->bookingId = $id;
        $this->booking();
    }

    public function cancel(CancelTableBookingAsStaffAction $cancel): void
    {
        $this->resetValidation();

        try {
            $cancel->handle($this->booking(), BookingActor::Admin, $this->reason);
        } catch (TableBookingRefusedException $e) {
            $this->addError('reason', $e->getMessage());
            $this->dispatch('crud-focus-invalid', field: 'reason');

            return;
        }

        session()->flash('success', 'The booking was cancelled. The customer and the restaurant see the reason.');
        $this->redirectRoute('admin.table-booking.show', ['id' => $this->bookingId], navigate: true);
    }

    public function render(): View
    {
        $booking = $this->booking();

        return view('admin::table-booking.detail', [
            'booking' => $booking,
            'canCancel' => app(TableBookingStateMachine::class)->allows($booking->current_status, TableBookingStatus::Cancelled, BookingActor::Admin),
        ])->layoutData([
            'pageTitle' => 'Table booking '.$booking->reference,
            'breadcrumbs' => [['label' => 'Table bookings', 'route' => 'admin.table-booking.index'], ['label' => $booking->reference]],
        ]);
    }

    private function booking(): TableBooking
    {
        return app(TableBookingRepositoryContract::class)->find($this->bookingId) ?? abort(404);
    }
}
