<?php

declare(strict_types=1);

namespace App\Actions\Payment;

use App\Actions\Payment\Concerns\ChangesPaymentStatus;
use App\Enums\PaymentStatus;
use App\Exceptions\PaymentFailedException;
use App\Models\Payment;
use App\Payment\Contracts\PaymentGateway;
use App\Support\IstDate;

/**
 * Requirement 7.7: a cancelled booking that was paid online gets its money
 * back. It moves the payment and nothing else, so it also returns an extra
 * payment for something already paid, a store order included.
 */
final class RefundBookingPaymentAction
{
    use ChangesPaymentStatus;

    public function __construct(private readonly PaymentGateway $gateway) {}

    public function handle(Payment $payment, string $reason): Payment
    {
        if (! $payment->isRefundable() || ! $payment->isOnline()) {
            throw PaymentFailedException::notRefundable($payment->status);
        }

        if ($payment->gateway !== $this->gateway->key()) {
            throw PaymentFailedException::wrongGateway((string) $payment->gateway, $this->gateway->key());
        }

        $refund = $this->gateway->refund($payment, (int) $payment->amount_paise);

        return $this->applyPaymentStatus($payment, PaymentStatus::Refunded, [
            'gateway_refund_id' => $refund->gatewayRefundId,
            'refunded_at' => IstDate::now(),
            'failure_reason' => $reason,
        ]);
    }
}
