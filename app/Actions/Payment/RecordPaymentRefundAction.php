<?php

declare(strict_types=1);

namespace App\Actions\Payment;

use App\Actions\Payment\Concerns\ChangesPaymentStatus;
use App\Enums\PaymentStatus;
use App\Models\Payment;
use App\Payment\Data\GatewayRefund;
use App\Support\IstDate;

/**
 * Writes a gateway refund onto its payment row. A whole refund ends the
 * payment (Refunded). A refund for some returned products leaves it Paid: the
 * rest of the money stands, and refunded_at stops a second refund.
 */
final class RecordPaymentRefundAction
{
    use ChangesPaymentStatus;

    public function handle(Payment $payment, GatewayRefund $refund, bool $whole): Payment
    {
        $stamps = [
            'gateway_refund_id' => $refund->gatewayRefundId,
            'refunded_at' => IstDate::now(),
        ];

        if ($whole) {
            return $this->applyPaymentStatus($payment, PaymentStatus::Refunded, $stamps);
        }

        $payment->forceFill($stamps)->save();

        return $payment->refresh();
    }
}
