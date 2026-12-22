<?php

declare(strict_types=1);

namespace App\Actions\TableBooking;

use App\Actions\Payment\RefundBookingPaymentAction;
use App\Models\Payment;
use App\Models\TableBooking;
use Throwable;

/**
 * Requirement 7.7, as for service bookings: a rejected or cancelled table
 * booking paid online gets its money back in full. The booking has already
 * stopped, so a refused refund is reported and the payment stays Paid, for
 * admin to send back by hand.
 */
final class RefundTableBookingAction
{
    public function handle(TableBooking $booking, string $reason): void
    {
        Payment::query()->where('table_booking_id', $booking->id)->captured()->get()
            ->filter(fn (Payment $payment): bool => $payment->isOnline())
            ->each(function (Payment $payment) use ($reason): void {
                try {
                    app(RefundBookingPaymentAction::class)->handle($payment, $reason);
                } catch (Throwable $e) {
                    report($e);
                }
            });
    }
}
