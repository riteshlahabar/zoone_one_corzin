<?php

declare(strict_types=1);

namespace App\Actions\Payment;

use App\Exceptions\PaymentFailedException;
use App\Models\Payment;
use App\Payment\Contracts\PaymentGateway;
use App\Payment\Data\GatewayRefund;
use App\Payment\Exceptions\GatewayRefusedException;
use App\Repositories\Contracts\RefundRequestRepositoryContract;

/**
 * Sends money back through the gateway that took it. Writes nothing:
 * RecordPaymentRefundAction does, once this has answered.
 *
 * One customer payment may cover several store orders, each with its own row
 * and amount. A row may be refunded in parts, product by product, but never
 * for more than its own amount in all, so together they can never exceed what
 * the customer paid.
 */
final class SendGatewayRefundAction
{
    public function __construct(
        private readonly PaymentGateway $gateway,
        private readonly RefundRequestRepositoryContract $refunds,
    ) {}

    /**
     * @param  string|null  $reference  what this part refund is for, the same on a retry; null sends the whole payment back
     *
     * @throws PaymentFailedException|GatewayRefusedException
     */
    public function handle(Payment $payment, int $amountPaise, ?string $reference = null): GatewayRefund
    {
        $this->assertPossible($payment, $amountPaise);

        return $this->gateway->refund($payment, $amountPaise, $reference);
    }

    /** @throws PaymentFailedException */
    public function assertPossible(Payment $payment, int $amountPaise): void
    {
        if (! $payment->status->isRefundable()) {
            throw PaymentFailedException::notRefundable($payment->status);
        }

        $sentBack = $payment->isPartRefunded() ? $this->refunds->sentBackOnOrder((int) $payment->order_id)->toPaise() : 0;

        // Refunded, and no request says for how much: nothing more may go.
        if ($payment->isPartRefunded() && $sentBack === 0) {
            throw PaymentFailedException::alreadyRefunded();
        }

        // The driver bound today is not necessarily the one holding this
        // money: an order paid before a gateway switch has to go back through
        // the provider that took it.
        if ($payment->gateway !== $this->gateway->key()) {
            throw PaymentFailedException::wrongGateway((string) $payment->gateway, $this->gateway->key());
        }

        if ($amountPaise <= 0 || $sentBack + $amountPaise > (int) $payment->amount_paise) {
            throw PaymentFailedException::refundTooLarge($amountPaise, (int) $payment->amount_paise, $sentBack);
        }
    }
}
