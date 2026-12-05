<?php

declare(strict_types=1);

namespace App\Actions\Payment;

use App\Enums\OrderStatus;
use App\Exceptions\PaymentFailedException;
use App\Models\Order;
use App\Models\Payment;
use App\Payment\Contracts\PaymentGateway;

/**
 * Open a payment on an order that is waiting for one.
 *
 * Writes the attempt at PaymentStatus::Created and registers the amount with
 * the provider. Nothing about the order changes: an order leaves
 * pending_payment only when VerifyPaymentAction has seen the money.
 *
 * The gateway is called after the row exists and outside any transaction. A
 * provider call held open inside one would keep a write lock for the length of
 * a network round trip, and the row it would roll back — an attempt that was
 * never registered — is a row worth keeping.
 */
final class InitiatePaymentAction
{
    public function __construct(private readonly PaymentGateway $gateway) {}

    /** @throws PaymentFailedException */
    public function handle(Order $order): Payment
    {
        if ($order->status !== OrderStatus::PendingPayment) {
            throw PaymentFailedException::orderNotPayable($order->status);
        }

        // Cheap belt to the status check above: an order can only be paid once,
        // and a second captured attempt would be a second charge.
        if ($order->payments()->captured()->exists()) {
            throw PaymentFailedException::alreadyPaid((string) $order->order_number);
        }

        $payment = Payment::query()->create([
            'order_id' => $order->id,
            'gateway' => $this->gateway->key(),
            'amount_paise' => (int) $order->grand_total_paise,
        ]);

        $opened = $this->gateway->createOrder($payment);

        // The provider telling us it is collecting a different figure is the
        // one thing worth catching before the customer is sent to it.
        if ($opened->amountPaise !== (int) $payment->amount_paise) {
            throw PaymentFailedException::amountMismatch(
                (int) $payment->amount_paise,
                $opened->amountPaise,
            );
        }

        $payment->forceFill(['gateway_order_id' => $opened->gatewayOrderId])->save();

        return $payment->refresh();
    }
}
