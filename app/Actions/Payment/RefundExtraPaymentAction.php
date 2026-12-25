<?php

declare(strict_types=1);

namespace App\Actions\Payment;

use App\Enums\PaymentStatus;
use App\Models\Payment;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * An order or booking paid twice: a gateway order replaced by a newer one can
 * still be paid, before or after it. The first payment is the order's or the
 * booking's, which stays as it is; the second goes back in full.
 */
final class RefundExtraPaymentAction
{
    public function __construct(private readonly RefundBookingPaymentAction $refund) {}

    /** @return bool whether it was extra; a refund the gateway refuses is logged and the payment stays Paid */
    public function handle(int $paymentId): bool
    {
        $payment = Payment::query()->findOrFail($paymentId);

        if (! $this->isPaidByAnother($payment)) {
            return false;
        }

        try {
            $this->refund->handle($payment, 'Already paid by another payment.');
        } catch (Throwable $e) {
            Log::error('Extra payment could not be refunded automatically.', [
                'payment' => $paymentId, 'gateway_payment' => $payment->gateway_payment_id, 'error' => $e->getMessage(),
            ]);
        }

        return true;
    }

    /** Refunded counts too: that payment was the order's, so this one is still on top of it. */
    private function isPaidByAnother(Payment $payment): bool
    {
        return Payment::query()->whereKeyNot($payment->id)
            ->whereIn('status', [PaymentStatus::Paid->value, PaymentStatus::Refunded->value])
            ->where('order_id', $payment->order_id)
            ->where('booking_id', $payment->booking_id)
            ->where('table_booking_id', $payment->table_booking_id)
            ->where('lodging_booking_id', $payment->lodging_booking_id)
            ->exists();
    }
}
