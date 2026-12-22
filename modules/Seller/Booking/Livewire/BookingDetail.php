<?php

declare(strict_types=1);

namespace Modules\Seller\Booking\Livewire;

use App\Actions\Booking\ApproveRescheduleAction;
use App\Actions\Booking\CompleteBookingAction;
use App\Actions\Booking\ConfirmBookingAction;
use App\Actions\Booking\DeclineBookingAction;
use App\Actions\Booking\DeclineRescheduleAction;
use App\Actions\Booking\StartBookingAction;
use App\Booking\BookingPaymentPosition;
use App\Booking\SlotCalendar;
use App\Booking\StoredTime;
use App\Enums\BookingActor;
use App\Enums\BookingStatus;
use App\Exceptions\BookingBlockedException;
use App\Exceptions\BookingTransitionDeniedException;
use App\Models\Booking;
use App\Repositories\Contracts\BookingRepositoryContract;
use App\StateMachine\BookingStateMachine;
use App\Support\IstDate;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Modules\Seller\Shell\CurrentStore;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * One booking and the moves the provider may make on it. The buttons come
 * from BookingStateMachine::next() as the provider; findForSeller() scopes
 * the id to the signed-in store, so another store's booking is a 404 —
 * that covers every action below, provider cancel included.
 */
#[Layout('cuba.layouts.master')]
final class BookingDetail extends Component
{
    use Concerns\CancelsAsProvider;
    use Concerns\ProposesChange;

    public int $bookingId;

    public bool $declining = false;

    public string $reason = '';

    public string $rescheduleNote = '';

    public function mount(int $id): void
    {
        $this->bookingId = $id;
        $this->booking();
    }

    public function move(string $target): void
    {
        $booking = $this->booking();
        $status = BookingStatus::tryFrom($target);

        if ($status === null || ! in_array($status, $this->moves($booking), true)) {
            session()->now('error', 'That is not a move you can make on this booking now.');

            return;
        }

        if ($status === BookingStatus::Declined && ! $this->declining) {
            $this->declining = true;

            return;
        }

        try {
            $booking = match ($status) {
                BookingStatus::Confirmed => app(ConfirmBookingAction::class)->handle($booking),
                BookingStatus::InProgress => app(StartBookingAction::class)->handle($booking),
                BookingStatus::Completed => app(CompleteBookingAction::class)->handle($booking),
                BookingStatus::Declined => app(DeclineBookingAction::class)->handle($booking, $this->validateReason()),
                default => throw new BookingTransitionDeniedException('Not a provider move.'),
            };
        } catch (BookingTransitionDeniedException|BookingBlockedException $e) {
            session()->now('error', $e->getMessage());

            return;
        }

        $this->reset('declining', 'reason');
        session()->flash('success', 'Booking moved to '.$status->label().'.'
            .($status === BookingStatus::Declined ? ' '.BookingPaymentPosition::of($booking)->afterCancellingForStaff() : ''));

        // Reload over wire:navigate: the flash banner and the sidebar's
        // Bookings badge belong to the layout, which a Livewire update does
        // not redraw, so the seller would otherwise see a stale count.
        $this->redirectRoute('seller.booking.show', ['id' => $this->bookingId], navigate: true);
    }

    public function cancelDecline(): void
    {
        $this->reset('declining', 'reason');
        $this->resetValidation();
    }

    public function approveReschedule(ApproveRescheduleAction $approve): void
    {
        try {
            $approve->handle($this->booking());
            session()->now('success', 'New time approved. The customer sees it now.');
        } catch (BookingBlockedException $e) {
            session()->now('error', $e->getMessage());
        }
    }

    public function declineReschedule(DeclineRescheduleAction $decline): void
    {
        try {
            $decline->handle($this->booking(), $this->rescheduleNote);
            $this->reset('rescheduleNote');
            session()->now('success', 'Request declined. The original time stays.');
        } catch (BookingBlockedException $e) {
            session()->now('error', $e->getMessage());
        }
    }

    public function render(SlotCalendar $calendar): View
    {
        $booking = $this->booking();
        $asked = $booking->hasPendingReschedule()
            ? [(int) $booking->seller_id, StoredTime::of($booking->reschedule_starts_at), (int) $booking->duration_max_minutes, (int) $booking->id]
            : null;
        $askedTimeIsFree = $asked !== null && $calendar->isFree(...$asked);

        return view('seller-booking::detail', [
            'booking' => $booking,
            'payment' => BookingPaymentPosition::of($booking),
            'moves' => $this->moves($booking),
            'canCancel' => $this->providerMayCancel($booking),
            ...$this->proposableSlots($booking),
            'minDate' => IstDate::forInput(IstDate::today()),
            'maxDate' => IstDate::forInput(IstDate::today()->addDays(SlotCalendar::HORIZON_DAYS)),
            'askedTimeIsFree' => $askedTimeIsFree,
            'askedTimeBreak' => $asked === null || $askedTimeIsFree ? null : $calendar->breakInTheWay(...$asked),
        ])->layoutData([
            'pageTitle' => $booking->reference,
            'breadcrumbs' => [['label' => 'Bookings', 'route' => 'seller.booking.index'], ['label' => $booking->reference]],
        ]);
    }

    /** @return list<BookingStatus> */
    private function moves(Booking $booking): array
    {
        // Cancelling has its own button and reason box (CancelsAsProvider).
        return array_values(array_filter(
            app(BookingStateMachine::class)->next($booking->status, BookingActor::Provider),
            // Cancelling and proposing have their own forms.
            fn (BookingStatus $target): bool => ! in_array($target, [BookingStatus::Cancelled, BookingStatus::AwaitingCustomer], true)
                && ! ($target === BookingStatus::Confirmed && $booking->service?->isQuotationOnly() && (int) $booking->price_paise === 0),
        ));
    }

    private function validateReason(): string
    {
        $this->validate(
            ['reason' => ['required', 'string', 'max:300']],
            ['reason.required' => 'Tell the customer why you cannot take this booking.', 'reason.max' => 'Keep the reason under 300 characters.'],
        );

        return trim($this->reason);
    }

    private function booking(): Booking
    {
        return app(BookingRepositoryContract::class)->findForSeller($this->bookingId, (int) app(CurrentStore::class)->orFail()->id)
            ?? throw new NotFoundHttpException;
    }
}
