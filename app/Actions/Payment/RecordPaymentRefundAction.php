<?php

declare(strict_types=1);

namespace App\Actions\Payment;

use App\Actions\Payment\Concerns\ChangesPaymentStatus;
use App\Enums\PaymentStatus;
use App\Models\Payment;
use App\Payment\Data\GatewayRefund;
use App\Support\IstDate;

/**
 * Writes a gateway refund onto its payment row. The refund that returns the
 * last of the money ends the payment (Refunded). A refund for some products
 * leaves it Paid: the rest stands. The row names the latest refund; each
 * product refund keeps its own id and date on its refund request.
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
