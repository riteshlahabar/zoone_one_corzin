<?php

declare(strict_types=1);

namespace App\Actions\Subscription;

use App\Actions\SubscriptionCoupon\HoldSubscriptionCouponAction;
use App\Actions\SubscriptionCoupon\QuoteSubscriptionCouponAction;
use App\Enums\RevenueModel;
use App\Enums\SubscriptionStatus;
use App\Exceptions\SubscriptionBlockedException;
use App\Exceptions\SubscriptionCouponRejectedException;
use App\Models\Seller;
use App\Models\SellerSubscription;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Repositories\Contracts\SubscriptionRepositoryContract;
use App\SubscriptionCoupon\SubscriptionCouponQuote;
use Illuminate\Support\Facades\DB;

/**
 * A store picks a plan.
 *
 * A paid plan waits for an admin to confirm the money arrived: the offline
 * gateway has no signed callback, so no seller-side screen may activate a
 * paid period by itself. A free plan is activated at once, but only once per
 * store — otherwise it would be an endless free subscription.
 *
 * A plan coupon is checked again here on its locked row and its price kept on
 * the request, so nothing done to the coupon later changes what is paid. One
 * that leaves nothing to pay starts the plan at once, without a gateway.
 *
 * One open request per store; the store row is locked so two quick clicks
 * cannot open two.
 */
final class RequestSubscriptionAction
{
    public function __construct(
        private readonly SubscriptionRepositoryContract $subscriptions,
        private readonly ActivateSubscriptionAction $activate,
        private readonly QuoteSubscriptionCouponAction $coupons,
    ) {}

    /**
     * @param  SubscriptionCouponQuote|null  $coupon  the coupon and total the seller was shown
     *
     * @throws SubscriptionBlockedException
     * @throws SubscriptionCouponRejectedException
     */
    public function handle(Seller $seller, SubscriptionPlan $plan, ?string $paymentReference, User $by, ?SubscriptionCouponQuote $coupon = null): SellerSubscription
    {
        if (! $plan->is_active) {
            throw new SubscriptionBlockedException('That plan is no longer offered. Pick another one.');
        }

        // Point 71: a Commission-only store never gets a subscription record.
        $model = Seller::query()->whereKey($seller->id)->first(['id', 'revenue_model'])?->revenue_model;
        if ($model === RevenueModel::CommissionOnly) {
            throw new SubscriptionBlockedException('This store is Commission only, so no subscription is needed.');
        }

        // Requirement 6.5 / answer 3: the plan must be offered to the store's main category.
        if (! SubscriptionPlan::query()->whereKey($plan->id)->forCategory($seller->category_id === null ? null : (int) $seller->category_id)->exists()) {
            throw new SubscriptionBlockedException('That plan is not offered for this store\'s category. Pick another one.');
        }

        return DB::transaction(function () use ($seller, $plan, $paymentReference, $by, $coupon): SellerSubscription {
            Seller::query()->whereKey($seller->id)->lockForUpdate()->first();
            $quote = $coupon === null ? null : $this->coupons->locked($seller, $plan, $coupon);

            if ($this->subscriptions->pendingFor((int) $seller->id) !== null) {
                throw new SubscriptionBlockedException(
                    'You already have a plan request waiting for a payment check. ZooneOne will confirm it shortly.',
                );
            }

            if ($plan->isFree() && $this->usedFreePlan($seller, $plan)) {
                throw new SubscriptionBlockedException('The free plan can be taken only once. Pick a paid plan to continue.');
            }

            $price = $quote?->total() ?? $plan->price();
            $reference = $price->isZero() ? null : $paymentReference;

            $subscription = SellerSubscription::query()->create([
                'seller_id' => $seller->id,
                'subscription_plan_id' => $plan->id,
                'plan_name' => $plan->name,
                'price_paise' => $price->toPaise(),
                'duration_days' => $plan->duration_days,
                'duration_months' => $plan->duration_months,
                'payment_reference' => $reference,
                'subscription_coupon_id' => $quote?->coupon->id,
                'coupon_code' => $quote?->coupon->code,
                'coupon_discount_paise' => $quote?->discount->toPaise(),
                'coupon_held_until' => $quote === null || $reference !== null ? null : now()->addMinutes(HoldSubscriptionCouponAction::MINUTES),
            ]);

            return $price->isZero()
                ? $this->activate->handle($subscription, $by, $quote === null
                    ? 'Free plan, activated on request.'
                    : "Paid ₹0.00 with plan coupon {$quote->coupon->code}.")
                : $subscription;
        });
    }

    private function usedFreePlan(Seller $seller, SubscriptionPlan $plan): bool
    {
        return $seller->subscriptions()
            ->where('subscription_plan_id', $plan->id)
            ->where('status', SubscriptionStatus::Active->value)
            ->exists();
    }
}
