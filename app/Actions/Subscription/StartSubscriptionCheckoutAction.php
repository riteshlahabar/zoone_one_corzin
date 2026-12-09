<?php

declare(strict_types=1);

namespace App\Actions\Subscription;

use App\Enums\SubscriptionStatus;
use App\Exceptions\SubscriptionBlockedException;
use App\Models\SellerSubscription;
use App\Payment\Exceptions\GatewayRefusedException;
use App\Payment\Gateways\RazorpayGateway;
use App\Payment\Razorpay\RazorpayClient;

/**
 * Opens (or reuses) the Razorpay order a pending subscription is paid
 * against. The amount is the subscription's own snapshot, decided here on the
 * server — the browser only ever receives the order id to pay.
 */
final class StartSubscriptionCheckoutAction
{
    public function __construct(private readonly RazorpayClient $razorpay) {}

    /** Online payment is on: the Razorpay driver is chosen and its keys are set. */
    public function available(): bool
    {
        return config('payment.driver') === RazorpayGateway::KEY && $this->razorpay->isConfigured();
    }

    /** @throws SubscriptionBlockedException */
    public function handle(SellerSubscription $subscription): SellerSubscription
    {
        if ($subscription->status !== SubscriptionStatus::Pending || (int) $subscription->price_paise <= 0) {
            throw new SubscriptionBlockedException('This plan request cannot be paid online.');
        }

        if ($subscription->gateway_order_id !== null) {
            return $subscription;
        }

        try {
            $order = $this->razorpay->createOrder(
                (int) $subscription->price_paise,
                'sub_'.$subscription->id,
                [
                    'kind' => 'subscription',
                    'subscription_id' => (string) $subscription->id,
                    'seller_id' => (string) $subscription->seller_id,
                ],
            );
        } catch (GatewayRefusedException) {
            throw new SubscriptionBlockedException('Online payment is not available right now. Please try again in a few minutes.');
        }

        if ($order['amount'] !== (int) $subscription->price_paise || $order['id'] === '') {
            throw new SubscriptionBlockedException('The payment could not be opened for the right amount. Please try again.');
        }

        $subscription->forceFill([
            'gateway' => RazorpayGateway::KEY,
            'gateway_order_id' => $order['id'],
        ])->save();

        return $subscription->refresh();
    }
}
