<?php

declare(strict_types=1);

namespace App\Actions\Coupon;

use App\Models\Order;
use App\Repositories\Contracts\CouponRepositoryContract;
use App\Support\IstDate;

/**
 * Frees an order's coupon use when the order ends undelivered — cancelled or
 * rejected. Called inside those actions' transactions. Idempotent: an order
 * with no unreleased redemption is left alone, so a second call is a no-op.
 * The order keeps its coupon_code and discount snapshot as history.
 */
final class ReleaseCouponRedemptionAction
{
    public function __construct(private readonly CouponRepositoryContract $coupons) {}

    public function handle(Order $order): void
    {
        $redemption = $this->coupons->activeRedemptionForOrder((int) $order->id);

        if ($redemption === null) {
            return;
        }

        $redemption->forceFill(['released_at' => IstDate::now()])->save();
        $this->coupons->giveBackUse((int) $redemption->coupon_id);
    }
}
