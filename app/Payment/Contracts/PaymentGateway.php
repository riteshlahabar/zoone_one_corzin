<?php

declare(strict_types=1);

namespace App\Payment\Contracts;

use App\Models\Payment;
use App\Payment\Data\GatewayCallback;
use App\Payment\Data\GatewayOrder;
use App\Payment\Data\GatewayRefund;
use App\Payment\Exceptions\GatewayRefusedException;

/**
 * The only thing app/Actions/Payment knows about taking money.
 *
 * Razorpay Route is the intended v1 driver; the merchant account is not open
 * yet, so OfflineGateway is what is bound today. Everything above this line is
 * written once and does not change when the real driver arrives.
 *
 * A driver is a translator and nothing else: it talks to the provider and
 * reports what happened. It never writes a payments row, never touches an
 * order, and never decides whether a refund is owed — those are the actions'.
 */
interface PaymentGateway
{
    /** The value stored in payments.gateway, so a row says who holds the money. */
    public function key(): string;

    /**
     * Register the amount with the provider and hand back its reference. The
     * customer is sent to the provider with this; nothing is captured yet.
     *
     * @throws GatewayRefusedException
     */
    public function createOrder(Payment $payment): GatewayOrder;

    /**
     * Is this callback genuine, and is it about this payment? False means
     * forged or mismatched — the caller fails the payment, it does not retry.
     */
    public function verify(Payment $payment, GatewayCallback $callback): bool;

    /**
     * Send the whole amount back. v1 has no partial refund, so there is no
     * amount argument: it is always the payment's own.
     *
     * @throws GatewayRefusedException
     */
    public function refund(Payment $payment): GatewayRefund;
}
