<?php

declare(strict_types=1);

namespace App\Payment\Gateways;

use App\Models\Payment;
use App\Payment\Contracts\PaymentGateway;
use App\Payment\Data\GatewayCallback;
use App\Payment\Data\GatewayOrder;
use App\Payment\Data\GatewayRefund;
use App\Payment\Razorpay\RazorpayClient;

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

    public function verify(Payment $payment, GatewayCallback $callback): bool
    {
        return hash_equals((string) $payment->gateway_order_id, $callback->gatewayOrderId)
            && $this->client->paymentSignatureIsValid(
                $callback->gatewayOrderId,
                $callback->gatewayPaymentId,
                (string) $callback->signature,
            );
    }

    public function refund(Payment $payment): GatewayRefund
    {
        $refund = $this->client->refund((string) $payment->gateway_payment_id, (int) $payment->amount_paise);

        return new GatewayRefund(gatewayRefundId: $refund['id'], amountPaise: $refund['amount']);
    }
}
