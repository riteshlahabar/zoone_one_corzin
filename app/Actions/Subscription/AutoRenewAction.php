<?php

declare(strict_types=1);

namespace App\Actions\Subscription;

use App\Actions\Seller\RecordSellerEventAction;
use App\Enums\SellerEvent;
use App\Enums\SubscriptionStatus;
use App\Exceptions\SubscriptionBlockedException;
use App\Models\SellerSubscription;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Payment\Exceptions\GatewayRefusedException;
use App\Payment\OnlinePayments;
use App\Payment\Razorpay\RazorpayClient;
use Illuminate\Support\Facades\DB;

/**
 * Requirements 6.9–6.12: the seller turns automatic renewal on (with consent)
 * or off for one store's running subscription.
 *
 * With Razorpay the renewal runs on an authorised recurring arrangement: a
 * Razorpay plan made once per subscription plan (answer 9, never twice) and a
 * Razorpay subscription starting when the current period ends. The seller
 * approves the mandate at the link Razorpay returns. With the simulated
 * gateway the renewal is simulated by `subscriptions:renew`.
 */
final class AutoRenewAction
{
    public function __construct(
        private readonly OnlinePayments $online,
        private readonly RazorpayClient $razorpay,
    ) {}

    /** @return string|null a Razorpay link the seller opens to authorise the mandate */
    public function enable(SellerSubscription $subscription, bool $consent, User $by): ?string
    {
        if (! $consent) {
            throw new SubscriptionBlockedException('Tick the box to agree to automatic renewal charges before turning it on.');
        }

        if ($subscription->status !== SubscriptionStatus::Active || $subscription->ends_at === null || $subscription->ends_at->lessThanOrEqualTo(now())) {
            throw new SubscriptionBlockedException('Automatic renewal can be turned on for a running subscription only.');
        }

        if (! $this->online->available()) {
            throw new SubscriptionBlockedException('Automatic renewal needs online payment, which is not available right now.');
        }

        $plan = SubscriptionPlan::query()->find($subscription->subscription_plan_id);

        if ($plan === null || ! $plan->is_active) {
            throw new SubscriptionBlockedException('This plan is no longer offered, so it cannot renew. Choose a current plan when it ends.');
        }

        $link = null;
        $gatewaySubscriptionId = $subscription->gateway_subscription_id;

        if ($gatewaySubscriptionId === null) {
            if ($this->online->isSimulated()) {
                $gatewaySubscriptionId = 'sim_sub_'.bin2hex(random_bytes(7));
            } else {
                try {
                    $created = $this->razorpay->createSubscription($this->gatewayPlanId($plan), 120, [
                        'kind' => 'store_subscription',
                        'seller_id' => (string) $subscription->seller_id,
                        'subscription_id' => (string) $subscription->id,
                    ], $subscription->ends_at->getTimestamp());
                } catch (GatewayRefusedException) {
                    throw new SubscriptionBlockedException('Razorpay could not set up automatic renewal right now. Please try again later.');
                }

                $gatewaySubscriptionId = $created['id'];
                $link = $created['short_url'] ?: null;
            }
        }

        $subscription->forceFill([
            'auto_renew' => true,
            'auto_renew_consented_at' => now(),
            'gateway_subscription_id' => $gatewaySubscriptionId,
        ])->save();

        app(RecordSellerEventAction::class)->handle((int) $subscription->seller_id, SellerEvent::AutoRenewChanged, $by, 'Turned on with consent.');

        return $link;
    }

    public function disable(SellerSubscription $subscription, User $by): void
    {
        $id = (string) $subscription->gateway_subscription_id;

        if (str_starts_with($id, 'sub_')) {
            try {
                $this->razorpay->cancelSubscription($id);
            } catch (GatewayRefusedException) {
                throw new SubscriptionBlockedException('Razorpay could not stop the renewal right now. Please try again later.');
            }
        }

        $subscription->forceFill(['auto_renew' => false, 'gateway_subscription_id' => null])->save();

        app(RecordSellerEventAction::class)->handle((int) $subscription->seller_id, SellerEvent::AutoRenewChanged, $by, 'Turned off.');
    }

    /** Answer 9: one Razorpay plan per subscription plan, made once and kept. */
    private function gatewayPlanId(SubscriptionPlan $plan): string
    {
        return DB::transaction(function () use ($plan): string {
            $locked = SubscriptionPlan::query()->whereKey($plan->id)->lockForUpdate()->firstOrFail();

            if ($locked->gateway_plan_id !== null) {
                return (string) $locked->gateway_plan_id;
            }

            try {
                $made = $this->razorpay->createPlan($locked->name, (int) $locked->price_paise, (int) $locked->duration_months);
            } catch (GatewayRefusedException) {
                throw new SubscriptionBlockedException('Razorpay could not set up this plan for automatic renewal right now. Please try again later.');
            }

            $locked->forceFill(['gateway_plan_id' => $made['id']])->save();

            return $made['id'];
        });
    }
}
