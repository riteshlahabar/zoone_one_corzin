<?php

declare(strict_types=1);

namespace App\Payment\Gateways;

use App\Models\Payment;
use App\Payment\Contracts\PaymentGateway;
use App\Payment\Data\GatewayCallback;
use App\Payment\Data\GatewayOrder;
use App\Payment\Data\GatewayRefund;
use Carbon\CarbonInterface;

/**
 * The driver bound until the Razorpay merchant account is open.
 *
 * It takes no card and contacts nothing: it mints a local reference, and
 * confirms a payment when whoever took the money says so. That makes it the
 * cash-on-handover and bank-transfer path as well as the stand-in, which is
 * why it is a real driver rather than a test double.
 *
 * Because it cannot tell a genuine confirmation from a forged one, every
 * caller of it must be an authorised screen or an admin action. There is no
 * signature to fall back on — verify() checks only that the confirmation is
 * about this payment, and that is the whole of its security.
 */
final class OfflineGateway implements PaymentGateway
{
    public const KEY = 'offline';

    public function key(): string
    {
        return self::KEY;
    }

    public function createOrder(Payment $payment): GatewayOrder
    {
        return new GatewayOrder(
            gatewayOrderId: $this->reference('OFF'),
            amountPaise: (int) $payment->amount_paise,
        );
    }

    /**
     * No signature, so the only question is whether this confirmation names
     * the payment it claims to. A blank payment id is refused: the column is
     * the only reconciliation handle an offline payment has.
     */
    public function openOrder(int $amountPaise, string $receipt, array $notes = []): GatewayOrder
    {
        return new GatewayOrder(gatewayOrderId: $this->reference('OFF'), amountPaise: $amountPaise);
    }

    public function verify(Payment $payment, GatewayCallback $callback): bool
    {
        if ($callback->gatewayPaymentId === '') {
            return false;
        }

        return $callback->gatewayOrderId !== ''
            && hash_equals((string) $payment->gateway_order_id, $callback->gatewayOrderId);
    }

    public function refund(Payment $payment, int $amountPaise, ?string $reference = null): GatewayRefund
    {
        return new GatewayRefund(
            gatewayRefundId: $this->reference('OFR'),
            amountPaise: $amountPaise,
        );
    }

    /**
     * No-op: offline money is cash or a bank transfer the store or ZooneOne
     * already holds, so there is no provider account to move it between. The
     * hold lives only on the wallet ledger.
     */
    public function holdSellerShare(Payment $payment, int $amountPaise, CarbonInterface $releaseAt): ?string
    {
        return null;
    }

    /** 16 hex characters of randomness behind a prefix, so a glance says which. */
    private function reference(string $prefix): string
    {
        return $prefix.'-'.strtoupper(bin2hex(random_bytes(8)));
    }
}
