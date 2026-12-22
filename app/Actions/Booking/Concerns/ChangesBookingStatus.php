<?php

declare(strict_types=1);

namespace App\Actions\Booking\Concerns;

use App\Actions\Coupon\ReleaseCouponRedemptionAction;
use App\Actions\Engagement\OpenReviewPromptAction;
use App\Actions\Payment\RefundBookingPaymentAction;
use App\Actions\Wallet\RecordBookingCompletionAction;
use App\Booking\StoredTime;
use App\Enums\BookingActor;
use App\Enums\BookingEventKind;
use App\Enums\BookingStatus;
use App\Exceptions\BookingTransitionDeniedException;
use App\Models\Booking;
use App\Models\Payment;
use App\StateMachine\BookingStateMachine;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * The one way a booking's status moves: ask the state machine, write the
 * status and its stamp, append the event — in one transaction.
 *
 * A move clears any pending reschedule request on a terminal status, so a
 * cancelled booking never shows a request the provider can still approve.
 */
trait ChangesBookingStatus
{
    use RecordsBookingEvents;

    public function __construct(private readonly BookingStateMachine $machine) {}

    private function move(
        Booking $booking,
        BookingStatus $target,
        BookingActor $actor,
        BookingEventKind $event,
        ?string $reason = null,
    ): Booking {
        $this->machine->assert($booking->status, $target, $actor);

        DB::transaction(function () use ($booking, $target, $actor, $event, $reason): void {
            // The copy passed in may be old. A booking stopped meanwhile gave its
            // place on the calendar back, and must not take it again unchecked.
            $current = Booking::query()->whereKey($booking->id)->lockForUpdate()->firstOrFail(['id', 'status']);
            $this->machine->assert($current->status, $target, $actor);

            $now = StoredTime::now();
            $stamp = match ($target) {
                BookingStatus::Confirmed => ['confirmed_at' => $now],
                BookingStatus::InProgress => ['started_at' => $now],
                BookingStatus::Completed => ['completed_at' => $now],
                BookingStatus::Cancelled, BookingStatus::Declined => ['cancelled_at' => $now],
                default => [],
            };
            $clear = $target->isTerminal()
                ? ['reschedule_starts_at' => null, 'reschedule_reason' => null, 'reschedule_note' => null,
                    'proposed_starts_at' => null, 'proposed_price' => null]
                : [];

            $booking->forceFill([
                'status' => $target->value,
                'status_reason' => $reason,
                ...$stamp,
                ...$clear,
            ])->save();

            $this->record($booking, $event, $actor, $reason);

            // Requirement 8.4: commission is earned once the booking is
            // completed — written in the same transaction as the status.
            if ($target === BookingStatus::Completed) {
                app(RecordBookingCompletionAction::class)->handle($booking->refresh());
                app(OpenReviewPromptAction::class)->handle($booking);
            }

            // A cancelled or declined booking gives its coupon use back.
            if (in_array($target, [BookingStatus::Cancelled, BookingStatus::Declined], true)) {
                app(ReleaseCouponRedemptionAction::class)->handle($booking);
            }
        });

        $booking = $booking->refresh();

        // Requirement 7.7: a cancelled or declined booking paid online is refunded.
        if (in_array($target, [BookingStatus::Cancelled, BookingStatus::Declined], true)) {
            Payment::query()->where('booking_id', $booking->id)->captured()->get()
                ->filter(fn (Payment $p): bool => $p->isOnline())
                ->each(fn (Payment $p) => $this->refund($p, 'Booking '.strtolower($target->label()).'.'));
        }

        return $booking;
    }

    /**
     * The booking has already been stopped, so a refused refund is logged and
     * the payment stays Paid: BookingPaymentPosition then says it is owed.
     */
    private function refund(Payment $payment, string $reason): void
    {
        try {
            app(RefundBookingPaymentAction::class)->handle($payment, $reason);
        } catch (Throwable $e) {
            report($e);
        }
    }

    private function requireReason(?string $reason, string $message): string
    {
        $reason = trim((string) $reason);

        if ($reason === '') {
            throw new BookingTransitionDeniedException($message);
        }

        return $reason;
    }
}
