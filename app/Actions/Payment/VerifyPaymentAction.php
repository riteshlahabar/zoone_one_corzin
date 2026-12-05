<?php

declare(strict_types=1);

namespace App\Actions\Payment;

use App\Actions\Order\MarkOrderPlacedAction;
use App\Actions\Payment\Concerns\ChangesPaymentStatus;
use App\Enums\PaymentStatus;
use App\Exceptions\PaymentFailedException;
use App\Models\Payment;
use App\Payment\Contracts\PaymentGateway;
use App\Payment\Data\GatewayCallback;
use App\Support\IstDate;
use Illuminate\Support\Facades\DB;

/**
 * The money arrived. Called by the Razorpay webhook controller, never trusted
 * from a browser without the gateway verifying the callback first.
 *
 * This is the hinge of the whole order flow: it marks the attempt paid and, in
 * the same transaction, hands the order to MarkOrderPlacedAction so it enters
 * the seller's queue. One or both, never one alone — a paid payment with an
 * order still at pending_payment is money nobody is preparing food for.
 */
final class VerifyPaymentAction
{
    use ChangesPaymentStatus;

    public function __construct(
        private readonly PaymentGateway $gateway,
        private readonly MarkOrderPlacedAction $placeOrder,
    ) {}

    /** @throws PaymentFailedException */
    public function handle(Payment $payment, GatewayCallback $callback): Payment
    {
        $payment->loadMissing('order');

        if (! $this->gateway->verify($payment, $callback)) {
            // Recorded, not silently dropped: a forged or mismatched callback
            // is the one thing worth being able to find afterwards.
            $this->applyPaymentStatus($payment, PaymentStatus::Failed, [
                'failure_reason' => 'The gateway confirmation did not verify.',
            ]);

            throw PaymentFailedException::notVerified((string) $payment->order->order_number);
        }

        return DB::transaction(function () use ($payment, $callback): Payment {
            $paid = $this->applyPaymentStatus($payment, PaymentStatus::Paid, [
                'gateway_payment_id' => $callback->gatewayPaymentId,
                'paid_at' => IstDate::now(),
            ]);

            // Refuses on its own if the order has moved on — the state machine
            // gives PendingPayment -> Placed to the system actor only.
            $this->placeOrder->handle($paid->order);

            return $paid;
        });
    }
}
