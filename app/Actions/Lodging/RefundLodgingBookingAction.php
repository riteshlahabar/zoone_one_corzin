<?php

declare(strict_types=1);

namespace App\Actions\Lodging;

use App\Actions\Payment\RefundBookingPaymentAction;
use App\Models\LodgingBooking;
use App\Models\Payment;
use Throwable;

/**
 * As for table bookings: a rejected, cancelled or expired booking gets its
 * money back in full. It has already stopped, so a refund the gateway refuses
 * is reported and the payment stays Paid, for admin to send back by hand.
 */
final class RefundLodgingBookingAction
{
    public function __construct(private readonly RefundBookingPaymentAction $refund) {}

    public function handle(LodgingBooking $booking, string $reason): void
    {
        Payment::query()->where('lodging_booking_id', $booking->id)->captured()->get()
            ->filter(fn (Payment $payment): bool => $payment->isOnline())
            ->each(function (Payment $payment) use ($reason): void {
                try {
                    $this->refund->handle($payment, $reason);
                } catch (Throwable $e) {
                    report($e);
                }
            });
    }
}
