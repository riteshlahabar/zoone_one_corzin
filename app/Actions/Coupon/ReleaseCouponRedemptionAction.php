<?php

declare(strict_types=1);

namespace App\Actions\Coupon;

use App\Models\Booking;
use App\Models\LodgingBooking;
use App\Models\Order;
use App\Repositories\Contracts\CouponRepositoryContract;
use App\Support\IstDate;

/**
 * Frees a coupon use when an order ends undelivered (cancelled, rejected) or
 * a booking is cancelled or declined; a stay also when it expires unanswered.
 * Called inside those moves' transactions, on their locked row. Idempotent: nothing unreleased, nothing done. The order or
 * booking keeps its coupon_code and discount snapshot as history.
 */
final class ReleaseCouponRedemptionAction
{
    public function __construct(private readonly CouponRepositoryContract $coupons) {}

    public function handle(Order|Booking|LodgingBooking $source): void
    {
        $redemption = $this->coupons->activeRedemptionFor($source);

        if ($redemption === null) {
            return;
        }

        $redemption->forceFill(['released_at' => IstDate::now()])->save();
        $this->coupons->giveBackUse((int) $redemption->coupon_id);
    }
}
