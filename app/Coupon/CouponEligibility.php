<?php

declare(strict_types=1);

namespace App\Coupon;

use App\Exceptions\CouponRejectedException;
use App\Models\Coupon;
use App\Repositories\Contracts\CouponRepositoryContract;
use App\Support\IstDate;
use App\Support\Money;

/**
 * Every rule a coupon must pass on one basket, in the order a customer would
 * want to hear them. Returns the discount it is worth, or throws the one
 * reason it is not. Used by the cart (apply), checkout (quote) and
 * PlaceOrderAction (final check), so the three can never disagree.
 *
 * The caller must already have scoped the coupon to the basket's store.
 */
final class CouponEligibility
{
    public function __construct(private readonly CouponRepositoryContract $coupons) {}

    /** @throws CouponRejectedException */
    public function discountFor(Coupon $coupon, Money $subtotal, int $customerId): Money
    {
        $coupon->loadMissing('seller');
        $now = IstDate::now();

        if (! $coupon->is_active || $coupon->isBlocked()) {
            throw CouponRejectedException::inactive();
        }

        if ($coupon->starts_at->greaterThan($now)) {
            throw CouponRejectedException::notStarted($coupon->starts_at);
        }

        if ($coupon->ends_at->lessThan($now)) {
            throw CouponRejectedException::expired($coupon->ends_at);
        }

        $this->assertUsageLeft($coupon, $customerId);

        if ($coupon->first_order_only
            && $this->coupons->customerHasOrderedAt($customerId, (int) $coupon->seller_id)) {
            throw CouponRejectedException::firstOrderOnly((string) $coupon->seller->store_name);
        }

        if ($coupon->minOrder()->greaterThan($subtotal)) {
            throw CouponRejectedException::belowMinimum($coupon->minOrder(), $coupon->minOrder()->subtract($subtotal));
        }

        return CouponDiscount::on($coupon, $subtotal);
    }

    /**
     * The two counting rules. Called again by RedeemCouponAction on the
     * locked row, which is the check that holds under concurrent checkouts.
     *
     * @throws CouponRejectedException
     */
    public function assertUsageLeft(Coupon $coupon, int $customerId): void
    {
        if ($coupon->isExhausted()) {
            throw CouponRejectedException::usageLimitReached();
        }

        $limit = max(1, (int) $coupon->per_customer_limit);

        if ($this->coupons->activeRedemptionCount((int) $coupon->id, $customerId) >= $limit) {
            throw CouponRejectedException::alreadyUsed($limit);
        }
    }
}
