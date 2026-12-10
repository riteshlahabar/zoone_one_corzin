<?php

declare(strict_types=1);

namespace App\Actions\Coupon;

use App\Coupon\CouponEligibility;
use App\Enums\DeliveryType;
use App\Exceptions\CouponRejectedException;
use App\Models\Cart;
use App\Models\Coupon;
use App\Pricing\CartPricer;
use App\Repositories\Contracts\CouponRepositoryContract;

/**
 * A customer typing a code into one store's basket.
 *
 * The code is looked up only inside the basket's own store, so another
 * store's code reads as "not valid here". The cart must come from
 * CartRepository's customer-scoped lookup. Nothing is counted yet — usage is
 * taken when the order is placed.
 */
final class ApplyCouponAction
{
    public function __construct(
        private readonly CouponRepositoryContract $coupons,
        private readonly CouponEligibility $eligibility,
        private readonly CartPricer $pricer,
    ) {}

    /** @throws CouponRejectedException */
    public function handle(Cart $cart, string $code): Coupon
    {
        $cart->loadMissing('seller');
        $coupon = $this->coupons->findByCodeForSeller($code, (int) $cart->seller_id);

        if ($coupon === null) {
            throw CouponRejectedException::invalidCode((string) $cart->seller->store_name);
        }

        // The subtotal is goods only, so the fulfilment choice does not matter.
        $priced = $this->pricer->price($cart, DeliveryType::Pickup);
        $this->eligibility->discountFor($coupon, $priced->itemsTotal, (int) $cart->customer_id);

        $cart->forceFill(['coupon_id' => $coupon->id])->save();

        return $coupon;
    }
}
