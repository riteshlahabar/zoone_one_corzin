<?php

declare(strict_types=1);

namespace App\Actions\SubscriptionCoupon;

use App\Exceptions\SubscriptionCouponRejectedException;
use App\Models\Seller;
use App\Models\SubscriptionCoupon;
use App\Models\SubscriptionPlan;
use App\Repositories\Contracts\SubscriptionCouponRepositoryContract;
use App\SubscriptionCoupon\SubscriptionCouponEligibility;
use App\SubscriptionCoupon\SubscriptionCouponPricing;
use App\SubscriptionCoupon\SubscriptionCouponQuote;

/**
 * Prices a plan with a typed code, or says why it cannot be used. The amount
 * always comes from the coupon and plan rows, never from the browser.
 */
final class QuoteSubscriptionCouponAction
{
    public function __construct(
        private readonly SubscriptionCouponRepositoryContract $coupons,
        private readonly SubscriptionCouponEligibility $eligibility,
    ) {}

    /** @throws SubscriptionCouponRejectedException */
    public function handle(Seller $store, SubscriptionPlan $plan, string $code): SubscriptionCouponQuote
    {
        return $this->priced($store, $plan, $this->coupons->findByCode($code));
    }

    /**
     * The same check on the locked coupon row, for a payment being started.
     * Runs inside the caller's transaction, before it reads anything else, so
     * the uses counted here are the latest ones.
     *
     * @param  SubscriptionCouponQuote  $shown  what the seller last saw; a different total is never charged
     *
     * @throws SubscriptionCouponRejectedException
     */
    public function locked(Seller $store, SubscriptionPlan $plan, SubscriptionCouponQuote $shown): SubscriptionCouponQuote
    {
        $quote = $this->priced($store, $plan, $this->coupons->lock((int) $shown->coupon->id));

        if (! $quote->total()->equals($shown->total())) {
            throw SubscriptionCouponRejectedException::priceChanged($quote->total());
        }

        return $quote;
    }

    private function priced(Seller $store, SubscriptionPlan $plan, ?SubscriptionCoupon $coupon): SubscriptionCouponQuote
    {
        if ($coupon === null) {
            throw SubscriptionCouponRejectedException::invalidCode();
        }

        $this->eligibility->assertUsable($coupon, $plan, $store);

        return SubscriptionCouponPricing::quote($coupon, $plan->price());
    }
}
