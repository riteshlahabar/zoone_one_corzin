<?php

declare(strict_types=1);

namespace App\SubscriptionCoupon;

use App\Exceptions\SubscriptionCouponRejectedException;
use App\Models\Seller;
use App\Models\SubscriptionCoupon;
use App\Models\SubscriptionPlan;
use App\Repositories\Contracts\SubscriptionCouponRepositoryContract;
use App\Support\IstDate;

/**
 * Every rule a plan coupon must pass for one store and one plan. Used when the
 * seller applies it and again, on the locked coupon row, when the payment is
 * started, so the two can never disagree.
 *
 * A use is taken by a paid plan, and kept aside by a request that is being
 * paid right now. "Per seller" means the seller account: all its stores share
 * the limit.
 */
final class SubscriptionCouponEligibility
{
    public function __construct(private readonly SubscriptionCouponRepositoryContract $coupons) {}

    /**
     * @param  int|null  $ownRequestId  the store's own request, whose held use does not count against it
     *
     * @throws SubscriptionCouponRejectedException
     */
    public function assertUsable(SubscriptionCoupon $coupon, SubscriptionPlan $plan, Seller $store, ?int $ownRequestId = null): void
    {
        $today = IstDate::today();

        if (! $coupon->is_active) {
            throw SubscriptionCouponRejectedException::inactive();
        }

        if ($coupon->starts_on !== null && $coupon->starts_on->greaterThan($today)) {
            throw SubscriptionCouponRejectedException::notStarted($coupon->starts_on);
        }

        if ($coupon->ends_on !== null && $coupon->ends_on->lessThan($today)) {
            throw SubscriptionCouponRejectedException::expired($coupon->ends_on);
        }

        if (! $coupon->applies_to_all_plans && ! $coupon->plans()->whereKey($plan->id)->exists()) {
            throw SubscriptionCouponRejectedException::notForThisPlan($plan->name);
        }

        $this->assertUseLeftForSeller($coupon, (int) $store->seller_account_id, $ownRequestId);
        $this->assertUseLeft($coupon, $ownRequestId);
    }

    private function assertUseLeftForSeller(SubscriptionCoupon $coupon, int $accountId, ?int $ownRequestId): void
    {
        $limit = max(1, (int) $coupon->per_seller_limit);
        $held = $this->coupons->heldCount((int) $coupon->id, $ownRequestId, $accountId);
        $used = $this->coupons->usedCount((int) $coupon->id, $accountId);

        if ($used >= $limit) {
            throw SubscriptionCouponRejectedException::alreadyUsed($limit);
        }

        if ($used + $held >= $limit) {
            throw SubscriptionCouponRejectedException::heldByYourOtherStore();
        }
    }

    private function assertUseLeft(SubscriptionCoupon $coupon, ?int $ownRequestId): void
    {
        if ($coupon->usage_limit === null) {
            return;
        }

        $held = $this->coupons->heldCount((int) $coupon->id, $ownRequestId);
        $used = $this->coupons->usedCount((int) $coupon->id);

        if ($used >= $coupon->usage_limit) {
            throw SubscriptionCouponRejectedException::usageLimitReached();
        }

        if ($used + $held >= $coupon->usage_limit) {
            throw SubscriptionCouponRejectedException::lastUseBeingPaid();
        }
    }
}
