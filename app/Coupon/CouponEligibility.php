<?php

declare(strict_types=1);

namespace App\Coupon;

use App\Enums\CouponAppliesTo;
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

    /**
     * $subtotal is the basket's item subtotal, or the booking's package price.
     * $minimumOf names it in the below-minimum message ("booking" for a stay).
     *
     * @throws CouponRejectedException
     */
    public function discountFor(
        Coupon $coupon,
        Money $subtotal,
        int $customerId,
        CouponAppliesTo $use = CouponAppliesTo::Products,
        string $minimumOf = 'order',
    ): Money {
        $coupon->loadMissing('seller');
        $now = IstDate::now();
        $services = $use === CouponAppliesTo::Services;

        if (! $coupon->is_active || $coupon->isBlocked()) {
            throw CouponRejectedException::inactive();
        }

        if (! ($coupon->applies_to ?? CouponAppliesTo::Both)->covers($use)) {
            throw CouponRejectedException::notForThisUse($services);
        }

        if ($coupon->starts_at->greaterThan($now)) {
            throw CouponRejectedException::notStarted($coupon->starts_at);
        }

        if ($coupon->ends_at->lessThan($now)) {
            throw CouponRejectedException::expired($coupon->ends_at);
        }

        $this->assertUsageLeft($coupon, $customerId);

        if ($coupon->first_order_only && $this->hasHistory($customerId, (int) $coupon->seller_id, $services)) {
            $store = (string) $coupon->seller->store_name;

            throw $services ? CouponRejectedException::firstBookingOnly($store) : CouponRejectedException::firstOrderOnly($store);
        }

        if ($coupon->minOrder()->greaterThan($subtotal)) {
            throw CouponRejectedException::belowMinimum($coupon->minOrder(), $coupon->minOrder()->subtract($subtotal), $minimumOf);
        }

        return CouponDiscount::on($coupon, $subtotal);
    }

    /** "First order" means first order for a basket, first booking for a service. */
    private function hasHistory(int $customerId, int $sellerId, bool $services): bool
    {
        return $services
            ? $this->coupons->customerHasBookedAt($customerId, $sellerId)
            : $this->coupons->customerHasOrderedAt($customerId, $sellerId);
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
