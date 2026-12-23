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
 * Answer 10: a stand-in for Razorpay during development and testing.
 *
 * It behaves like Razorpay where it matters — an order id is opened, the
 * browser returns an order id, a payment id and a signature, and the server
 * checks the signature before anything is marked paid — but no money moves and
 * no outside service is called. The signature is an HMAC with the app key, so
 * a forged or altered callback still fails verification.
 *
 * Switched on with USE_RAZORPAY=false (or PAYMENT_DRIVER=simulated). Never use
 * it on a live site.
 */
final class SimulatedGateway implements PaymentGateway
{
    public const KEY = 'simulated';

    public function key(): string
    {
        return self::KEY;
    }

    public function createOrder(Payment $payment): GatewayOrder
    {
        return $this->openOrder((int) $payment->amount_paise, 'pay_'.$payment->id);
    }

    public function openOrder(int $amountPaise, string $receipt, array $notes = []): GatewayOrder
    {
        return new GatewayOrder(gatewayOrderId: 'sim_order_'.bin2hex(random_bytes(7)), amountPaise: $amountPaise);
    }

    public function verify(Payment $payment, GatewayCallback $callback): bool
    {
        return $callback->gatewayOrderId !== ''
            && hash_equals((string) $payment->gateway_order_id, $callback->gatewayOrderId)
            && self::signatureIsValid($callback->gatewayOrderId, $callback->gatewayPaymentId, (string) $callback->signature);
    }

    public function refund(Payment $payment, int $amountPaise, ?string $reference = null): GatewayRefund
    {
        return new GatewayRefund(gatewayRefundId: 'sim_rfnd_'.bin2hex(random_bytes(7)), amountPaise: $amountPaise);
    }

    public function holdSellerShare(Payment $payment, int $amountPaise, CarbonInterface $releaseAt): ?string
    {
        return null;
    }

    /** What the simulated checkout hands the browser: a payment id and its signature. */
    public static function paymentFor(string $gatewayOrderId): array
    {
        $paymentId = 'sim_pay_'.bin2hex(random_bytes(7));

        return ['payment_id' => $paymentId, 'signature' => self::sign($gatewayOrderId, $paymentId)];
    }

    public static function signatureIsValid(string $orderId, string $paymentId, string $signature): bool
    {
        return $orderId !== '' && $paymentId !== '' && $signature !== ''
            && hash_equals(self::sign($orderId, $paymentId), $signature);
    }

    private static function sign(string $orderId, string $paymentId): string
    {
        return hash_hmac('sha256', $orderId.'|'.$paymentId, (string) config('app.key'));
    }
}
