<?php

declare(strict_types=1);

namespace App\Actions\Subscription;

use App\Enums\SubscriptionStatus;
use App\Exceptions\SubscriptionBlockedException;
use App\Models\SellerSubscription;
use App\Payment\Gateways\SimulatedGateway;
use App\Payment\OnlinePayments;
use App\Payment\Razorpay\RazorpayClient;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * A subscription paid on Razorpay becomes active — once.
 *
 * Two doors, two proofs. Checkout's handler is believed only when its
 * signature (HMAC of order|payment with the key secret) verifies. The webhook
 * arrives already signature-checked by its controller and must also carry
 * the exact amount the order was opened for. Both may arrive for the same
 * payment, so the second one finds the plan active and changes nothing.
 */
final class ConfirmSubscriptionPaymentAction
{
    public function __construct(
        private readonly RazorpayClient $razorpay,
        private readonly ActivateSubscriptionAction $activate,
    ) {}

    /** @throws SubscriptionBlockedException */
    public function fromCheckout(SellerSubscription $subscription, string $orderId, string $paymentId, string $signature): SellerSubscription
    {
        if ($subscription->gateway_order_id === null
            || ! hash_equals((string) $subscription->gateway_order_id, $orderId)
            || ! $this->signatureIsValid($orderId, $paymentId, $signature)) {
            throw new SubscriptionBlockedException('We could not verify this payment. If money left your account, it will be confirmed automatically within a few minutes.');
        }

        return $this->settle($subscription, $paymentId);
    }

    /** For the signed webhook. Unknown orders and wrong amounts are ignored, not trusted. */
    public function fromWebhook(string $orderId, string $paymentId, int $amountPaise): ?SellerSubscription
    {
        $subscription = SellerSubscription::query()->where('gateway_order_id', $orderId)->first();

        if ($subscription === null || $amountPaise !== (int) $subscription->price_paise) {
            Log::warning('Razorpay webhook did not match a subscription.', ['order' => $orderId, 'amount' => $amountPaise]);

            return null;
        }

        return $this->settle($subscription, $paymentId);
    }

    private function signatureIsValid(string $orderId, string $paymentId, string $signature): bool
    {
        return app(OnlinePayments::class)->isSimulated()
            ? SimulatedGateway::signatureIsValid($orderId, $paymentId, $signature)
            : $this->razorpay->paymentSignatureIsValid($orderId, $paymentId, $signature);
    }

    private function settle(SellerSubscription $subscription, string $paymentId): SellerSubscription
    {
        if (preg_match('/^(sim_)?pay_[A-Za-z0-9]+$/', $paymentId) !== 1) {
            throw new SubscriptionBlockedException('That is not a Razorpay payment.');
        }

        return DB::transaction(function () use ($subscription, $paymentId): SellerSubscription {
            $fresh = SellerSubscription::query()->whereKey($subscription->id)->lockForUpdate()->firstOrFail();

            if ($fresh->status === SubscriptionStatus::Active) {
                return $fresh;
            }

            if ($fresh->status !== SubscriptionStatus::Pending) {
                // Paid after the seller cancelled: keep the money traceable for a refund.
                Log::warning('Razorpay payment for a closed subscription request.', ['subscription' => $fresh->id, 'payment' => $paymentId]);
                $fresh->forceFill(['gateway_payment_id' => $paymentId])->save();

                return $fresh;
            }

            $fresh->forceFill(['gateway_payment_id' => $paymentId])->save();

            return $this->activate->handle($fresh, null, "Paid online via Razorpay ({$paymentId}).");
        });
    }
}
