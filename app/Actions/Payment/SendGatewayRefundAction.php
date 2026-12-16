<?php

declare(strict_types=1);

namespace App\Actions\Payment;

use App\Exceptions\PaymentFailedException;
use App\Models\Payment;
use App\Payment\Contracts\PaymentGateway;
use App\Payment\Data\GatewayRefund;
use App\Payment\Exceptions\GatewayRefusedException;

/**
 * Sends money back through the gateway that took it. Writes nothing:
 * RecordPaymentRefundAction does, once this has answered.
 *
 * One customer payment may cover several store orders, each with its own row
 * and amount. A row is refunded once and never for more than its own amount,
 * so together they can never exceed what the customer paid.
 */
final class SendGatewayRefundAction
{
    public function __construct(private readonly PaymentGateway $gateway) {}

    /** @throws PaymentFailedException|GatewayRefusedException */
    public function handle(Payment $payment, int $amountPaise): GatewayRefund
    {
        $this->assertPossible($payment, $amountPaise);

        return $this->gateway->refund($payment, $amountPaise);
    }

    /** @throws PaymentFailedException */
    public function assertPossible(Payment $payment, int $amountPaise): void
    {
        if ($payment->isPartRefunded()) {
            throw PaymentFailedException::alreadyRefunded();
        }

        if (! $payment->isRefundable()) {
            throw PaymentFailedException::notRefundable($payment->status);
        }

        // The driver bound today is not necessarily the one holding this
        // money: an order paid before a gateway switch has to go back through
        // the provider that took it.
        if ($payment->gateway !== $this->gateway->key()) {
            throw PaymentFailedException::wrongGateway((string) $payment->gateway, $this->gateway->key());
        }

        if ($amountPaise <= 0 || $amountPaise > (int) $payment->amount_paise) {
            throw PaymentFailedException::refundTooLarge($amountPaise, (int) $payment->amount_paise);
        }
    }
}
