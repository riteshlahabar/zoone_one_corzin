<?php

declare(strict_types=1);

namespace App\Payment\Contracts;

use App\Models\Payment;
use App\Payment\Data\GatewayCallback;
use App\Payment\Data\GatewayOrder;
use App\Payment\Data\GatewayRefund;
use App\Payment\Exceptions\GatewayRefusedException;
use Carbon\CarbonInterface;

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
    /**
     * One gateway order for an amount that is not tied to a single payment row
     * (requirement 7.3: one customer transaction for several store orders).
     *
     * @param  array<string, string>  $notes
     *
     * @throws GatewayRefusedException
     */
    public function openOrder(int $amountPaise, string $receipt, array $notes = []): GatewayOrder;

    public function verify(Payment $payment, GatewayCallback $callback): bool;

    /**
     * Send part or all of a payment back. The caller decides the amount (what
     * was paid for the returned products) and never asks for more than the
     * payment holds.
     *
     * A repeated call must not move money twice: a driver that talks to a
     * provider passes it an idempotency key made from the row and $reference.
     * $reference tells several part refunds of one row apart, even for equal
     * amounts, and stays the same on a retry. Null is the one whole refund.
     *
     * @throws GatewayRefusedException
     */
    public function refund(Payment $payment, int $amountPaise, ?string $reference = null): GatewayRefund;

    /**
     * Move the store's share of a captured payment to the store, held by the
     * provider until the return window closes (Razorpay Route: a transfer with
     * on_hold = 1, on_hold_until = $releaseAt). Called once, on delivery, by
     * RecordOrderDeliveryAction, after the held ledger credit is posted.
     *
     * Returns the provider's transfer id, or null when the driver moves no
     * money between accounts (offline) or the store has no provider account.
     * Must not throw for a missing account: delivery never fails on it.
     */
    public function holdSellerShare(Payment $payment, int $amountPaise, CarbonInterface $releaseAt): ?string;
}
