<?php

declare(strict_types=1);

namespace App\Actions\Coupon;

use App\Coupon\CouponEligibility;
use App\Coupon\CouponQuote;
use App\Exceptions\CouponRejectedException;
use App\Models\Booking;
use App\Models\CouponRedemption;
use App\Models\LodgingBooking;
use App\Models\Order;
use App\Repositories\Contracts\CouponRepositoryContract;

/**
 * Takes one use of a coupon for a just-written order or booking. Must run
 * inside the placing action's transaction, so a refusal rolls it back; the
 * caller turns the refusal into its own checkout/booking message.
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

    /** @throws CouponRejectedException */
    public function handle(Order|Booking|LodgingBooking $source, CouponQuote $quote): CouponRedemption
    {
        $coupon = $this->coupons->lockForRedemption((int) $quote->coupon->id)
            ?? throw CouponRejectedException::inactive();

        $this->eligibility->assertUsageLeft($coupon, (int) $source->customer_id);

        if (! $this->coupons->takeUse((int) $coupon->id)) {
            throw CouponRejectedException::usageLimitReached();
        }

        return CouponRedemption::query()->create([
            'coupon_id' => $coupon->id,
            'order_id' => $source instanceof Order ? $source->id : null,
            'booking_id' => $source instanceof Booking ? $source->id : null,
            'lodging_booking_id' => $source instanceof LodgingBooking ? $source->id : null,
            'customer_id' => $source->customer_id,
            'discount_paise' => (int) $source->discount_paise,
        ]);
    }
}
