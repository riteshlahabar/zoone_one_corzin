<?php

declare(strict_types=1);

namespace App\Coupon;

use App\Actions\Coupon\RedeemCouponAction;
use App\Enums\CouponAppliesTo;
use App\Exceptions\BookingBlockedException;
use App\Exceptions\CouponRejectedException;
use App\Models\Booking;
use App\Models\Seller;
use App\Repositories\Contracts\CouponRepositoryContract;
use App\Support\Money;

/**
 * A seller coupon on a service booking. The code is looked up only in the
 * provider's own store and checked as a Services use, against the package
 * price (the visit fee is left out, as the delivery fee is for products).
 * Bookings are paid after service, so the discount is recorded on the
 * amount due.
 */
final class BookingCoupon
{
    public function __construct(
        private readonly CouponRepositoryContract $coupons,
        private readonly CouponEligibility $eligibility,
        private readonly RedeemCouponAction $redeem,
    ) {}

    /** @throws CouponRejectedException */
    public function check(Seller $provider, string $code, Money $price, int $customerId): CouponQuote
    {
        $coupon = $this->coupons->findByCodeForSeller($code, (int) $provider->id)
            ?? throw CouponRejectedException::invalidCode((string) $provider->store_name);

        return new CouponQuote(
            $coupon,
            $this->eligibility->discountFor($coupon, $price, $customerId, CouponAppliesTo::Services),
        );
    }

    /** For display: null with no code, a quote carrying the problem if it stopped applying. */
    public function quote(Seller $provider, ?string $code, Money $price, int $customerId): ?CouponQuote
    {
        if (trim((string) $code) === '') {
            return null;
        }

        $coupon = $this->coupons->findByCodeForSeller((string) $code, (int) $provider->id);

        if ($coupon === null) {
            return null;
        }

        try {
            return $this->check($provider, (string) $code, $price, $customerId);
        } catch (CouponRejectedException $e) {
            return new CouponQuote($coupon, Money::zero(), $e->getMessage());
        }
    }

    /**
     * For PlaceBookingAction: the quote to record, or a refusal on the coupon
     * field so the customer can remove it.
     *
     * @throws BookingBlockedException
     */
    public function forBooking(Seller $provider, ?string $code, Money $price, int $customerId): ?CouponQuote
    {
        if (trim((string) $code) === '') {
            return null;
        }

        try {
            return $this->check($provider, (string) $code, $price, $customerId);
        } catch (CouponRejectedException $e) {
            throw new BookingBlockedException($e->getMessage().' Remove the coupon to book without it.', 'couponCode');
        }
    }

    /** @throws BookingBlockedException */
    public function redeem(Booking $booking, ?CouponQuote $quote): void
    {
        if ($quote === null) {
            return;
        }

        try {
            $this->redeem->handle($booking, $quote);
        } catch (CouponRejectedException $e) {
            throw new BookingBlockedException($e->getMessage().' Remove the coupon to book without it.', 'couponCode');
        }
    }
}
