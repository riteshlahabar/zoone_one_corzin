<?php

declare(strict_types=1);

namespace App\Payment\Gateways;

use App\Models\Payment;
use App\Payment\Contracts\PaymentGateway;
use App\Payment\Data\GatewayCallback;
use App\Payment\Data\GatewayOrder;
use App\Payment\Data\GatewayRefund;
use App\Payment\Razorpay\RazorpayClient;
use Carbon\CarbonInterface;

/**
 * The Razorpay driver for order payments. Bound when PAYMENT_DRIVER=razorpay.
 *
 * verify() is what lifts the offline driver's constraint: a callback is only
 * believed when its HMAC signature, made with the key secret, matches this
 * payment's own Razorpay order id.
 */
final class RazorpayGateway implements PaymentGateway
{
    public const KEY = 'razorpay';

    public function __construct(private readonly RazorpayClient $client) {}

    public function key(): string
    {
        return self::KEY;
    }

    public function createOrder(Payment $payment): GatewayOrder
    {
        $order = $this->client->createOrder(
            (int) $payment->amount_paise,
            'pay_'.$payment->id,
            ['kind' => 'order', 'payment_id' => (string) $payment->id, 'order_id' => (string) $payment->order_id],
        );

        return new GatewayOrder(gatewayOrderId: $order['id'], amountPaise: $order['amount']);
    }

    public function openOrder(int $amountPaise, string $receipt, array $notes = []): GatewayOrder
    {
        $order = $this->client->createOrder($amountPaise, $receipt, $notes);

        return new GatewayOrder(gatewayOrderId: $order['id'], amountPaise: $order['amount']);
    }

    public function verify(Payment $payment, GatewayCallback $callback): bool
    {
        return hash_equals((string) $payment->gateway_order_id, $callback->gatewayOrderId)
            && $this->client->paymentSignatureIsValid(
                $callback->gatewayOrderId,
                $callback->gatewayPaymentId,
                (string) $callback->signature,
            );
    }

    /**
     * Several store orders share one Razorpay payment, so the key names our own
     * payment row too: a retry after a timeout gets the first refund back.
     */
    public function refund(Payment $payment, int $amountPaise): GatewayRefund
    {
        $paymentId = (string) $payment->gateway_payment_id;
        $refund = $this->client->refund($paymentId, $amountPaise, "refund-{$paymentId}-{$payment->id}");

        return new GatewayRefund(gatewayRefundId: $refund['id'], amountPaise: $refund['amount']);
    }

    /**
     * Razorpay Route seam — not live. A transfer needs the store's Route
     * linked account id (acc_…), and stores are not onboarded to Route yet,
     * so there is nowhere to send the share and this returns null. The ledger
     * hold still applies. When linked accounts exist, this becomes:
     *
     *   POST /payments/{gateway_payment_id}/transfers
     *   { "transfers": [{ "account": "acc_…", "amount": $amountPaise,
     *       "currency": "INR", "on_hold": 1,
     *       "on_hold_until": $releaseAt->getTimestamp() }] }
     *
     * and returns the transfer id (trf_…). A refund inside the window then
     * reverses the transfer before refunding the customer.
     */
    public function holdSellerShare(Payment $payment, int $amountPaise, CarbonInterface $releaseAt): ?string
    {
        return null;
    }
}
