<?php

declare(strict_types=1);

namespace Modules\Admin\Booking\Livewire;

use App\Actions\Booking\AdminCancelBookingAction;
use App\Enums\BookingActor;
use App\Enums\BookingStatus;
use App\Exceptions\BookingBlockedException;
use App\Exceptions\BookingTransitionDeniedException;
use App\Models\Booking;
use App\Models\Payment;
use App\StateMachine\BookingStateMachine;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Throwable;

/** Requirements 13.1–13.4: view a booking; cancel it with a required reason. No reassignment. */
#[Layout('cuba.layouts.master')]
class BookingDetail extends Component
{
    #[Locked]
    public int $bookingId;

    public string $reason = '';

    public function mount(int $id): void
    {
        abort_if(Booking::query()->find($id) === null, 404);
        $this->bookingId = $id;
    }

    public function cancel(): void
    {
        $this->validate(
            ['reason' => ['required', 'string', 'min:5', 'max:500']],
            ['reason.required' => 'Enter the reason for cancelling this booking.', 'reason.min' => 'Give at least 5 characters.', 'reason.max' => 'Keep the reason under 500 characters.'],
        );

        try {
            app(AdminCancelBookingAction::class)->handle($this->booking(), $this->reason);
            session()->flash('success', 'The booking was cancelled. The customer and provider see the reason.');
        } catch (BookingTransitionDeniedException|BookingBlockedException $e) {
            $this->addError('reason', $e->getMessage());

            return;
        } catch (Throwable $e) {
            report($e);
            session()->flash('error', 'The booking was cancelled, but the refund could not be completed automatically. Check the payment below.');
        }

        $this->redirectRoute('admin.booking.show', ['id' => $this->bookingId], navigate: true);
    }

    public function render(): View
    {
        $booking = $this->booking()->load(['seller:id,store_name,phone', 'customer:id,name,email,phone', 'events', 'service.category.parent']);

        return view('admin::booking.detail', [
            'booking' => $booking,
            'payments' => Payment::query()->where('booking_id', $booking->id)->orderBy('id')->get(),
            'canCancel' => app(BookingStateMachine::class)->allows($booking->status, BookingStatus::Cancelled, BookingActor::Admin),
        ])->layoutData([
            'pageTitle' => 'Booking '.$booking->reference,
            'breadcrumbs' => [['label' => 'Service bookings', 'route' => 'admin.booking.index'], ['label' => $booking->reference]],
        ]);
    }

    private function booking(): Booking
    {
        return Booking::query()->findOrFail($this->bookingId);
    }
}
