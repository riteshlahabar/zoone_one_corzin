<?php

declare(strict_types=1);

namespace App\Actions\Subscription;

use App\Actions\SubscriptionCoupon\HoldSubscriptionCouponAction;
use App\Enums\SubscriptionStatus;
use App\Exceptions\SubscriptionBlockedException;
use App\Models\SellerSubscription;
use App\Payment\Contracts\PaymentGateway;
use App\Payment\Exceptions\GatewayRefusedException;
use App\Payment\Gateways\RazorpayGateway;
use App\Payment\OnlinePayments;
use App\Payment\Razorpay\RazorpayClient;

/**
 * Opens (or reuses) the Razorpay order a pending subscription is paid
 * against. The amount is the subscription's own snapshot, decided here on the
 * server — the browser only ever receives the order id to pay.
 */
final class StartSubscriptionCheckoutAction
{
    public function __construct(private readonly RazorpayClient $razorpay) {}

    /** Online payment is on: Razorpay with its keys, or the simulated gateway (answer 10). */
    public function available(): bool
    {
        return app(OnlinePayments::class)->available();
    }

    /** @throws SubscriptionBlockedException */
    public function handle(SellerSubscription $subscription): SellerSubscription
    {
        if ($subscription->status !== SubscriptionStatus::Pending || (int) $subscription->price_paise <= 0) {
            throw new SubscriptionBlockedException('This plan request cannot be paid online.');
        }

        app(HoldSubscriptionCouponAction::class)->handle($subscription);

        $gateway = app(PaymentGateway::class);

        if ($subscription->gateway_order_id !== null) {
            if ($subscription->gateway === $gateway->key()) {
                return $subscription->refresh();
            }

            // The gateway was switched since. A real Razorpay order can still be paid,
            // so it is kept; a test order means nothing to Razorpay and is replaced.
            if ($subscription->gateway === RazorpayGateway::KEY) {
                throw new SubscriptionBlockedException('This plan request was opened on Razorpay. Cancel the request and choose the plan again.');
            }
        }

        try {
            $opened = $gateway->openOrder(
                (int) $subscription->price_paise,
                'sub_'.$subscription->id,
                [
                    'kind' => 'subscription',
                    'subscription_id' => (string) $subscription->id,
                    'seller_id' => (string) $subscription->seller_id,
                ],
            );
            $order = ['id' => $opened->gatewayOrderId, 'amount' => $opened->amountPaise];
        } catch (GatewayRefusedException) {
            throw new SubscriptionBlockedException('Online payment is not available right now. Please try again in a few minutes.');
        }

        if ($order['amount'] !== (int) $subscription->price_paise || $order['id'] === '') {
            throw new SubscriptionBlockedException('The payment could not be opened for the right amount. Please try again.');
        }

        $subscription->forceFill([
            'gateway' => $gateway->key(),
            'gateway_order_id' => $order['id'],
        ])->save();

        return $subscription->refresh();
    }
}
