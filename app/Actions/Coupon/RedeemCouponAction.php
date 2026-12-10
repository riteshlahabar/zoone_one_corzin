<?php

declare(strict_types=1);

namespace App\Actions\Coupon;

use App\Coupon\CouponEligibility;
use App\Coupon\CouponQuote;
use App\Exceptions\CheckoutBlockedException;
use App\Exceptions\CouponRejectedException;
use App\Models\CouponRedemption;
use App\Models\Order;
use App\Repositories\Contracts\CouponRepositoryContract;

/**
 * Takes one use of a coupon for a just-written order. Must run inside
 * PlaceOrderAction's transaction, so a refusal here rolls the order back.
 *
 * Two guards against over-use by concurrent checkouts: the coupon row is
 * locked before the per-customer count is read, and used_count is raised by
 * a conditional UPDATE that matches nothing once the limit is reached.
 */
final class RedeemCouponAction
{
    public function __construct(
        private readonly CouponRepositoryContract $coupons,
        private readonly CouponEligibility $eligibility,
    ) {}

    /** @throws CheckoutBlockedException */
    public function handle(Order $order, CouponQuote $quote): CouponRedemption
    {
        $code = (string) $quote->coupon->code;
        $coupon = $this->coupons->lockForRedemption((int) $quote->coupon->id);

        if ($coupon === null) {
            throw new CheckoutBlockedException("Coupon {$code} no longer exists. Remove it in your basket.");
        }

        try {
            $this->eligibility->assertUsageLeft($coupon, (int) $order->customer_id);
        } catch (CouponRejectedException $e) {
            throw new CheckoutBlockedException("Coupon {$code}: {$e->getMessage()} Remove it in your basket.");
        }

        if (! $this->coupons->takeUse((int) $coupon->id)) {
            throw new CheckoutBlockedException("Coupon {$code}: This coupon has reached its usage limit. Remove it in your basket.");
        }

        return CouponRedemption::query()->create([
            'coupon_id' => $coupon->id,
            'order_id' => $order->id,
            'customer_id' => $order->customer_id,
            'discount_paise' => (int) $order->discount_paise,
        ]);
    }
}
