<?php

declare(strict_types=1);

namespace App\Coupon;

use App\Actions\Coupon\RedeemCouponAction;
use App\Enums\CouponAppliesTo;
use App\Exceptions\CouponRejectedException;
use App\Exceptions\LodgingRefusedException;
use App\Models\Coupon;
use App\Models\LodgingBooking;
use App\Models\Seller;
use App\Payment\OnlinePayments;
use App\Repositories\Contracts\CouponRepositoryContract;
use App\Support\Money;

/**
 * A lodge's coupon on a stay, against the full room total (rooms × nights ×
 * price). Looked up only in the lodge's own store and checked as a Services
 * use, as for a service booking (BookingCoupon). One rule more: a stay is
 * always paid online, so the coupon must leave an amount that can be.
 */
final class LodgingCoupon
{
    public function __construct(
        private readonly CouponRepositoryContract $coupons,
        private readonly CouponEligibility $eligibility,
        private readonly RedeemCouponAction $redeem,
        private readonly OnlinePayments $payments,
    ) {}

    /**
     * A code the customer typed or chose.
     *
     * @throws CouponRejectedException
     */
    public function check(Seller $lodge, string $code, Money $total, int $customerId): CouponQuote
    {
        $coupon = $this->coupons->findByCodeForSeller($code, (int) $lodge->id)
            ?? throw CouponRejectedException::invalidCode((string) $lodge->store_name);

        return new CouponQuote($coupon, $this->discount($coupon, $total, $customerId));
    }

    /** The coupon already on the page: its problem when it stopped applying, null once the lodge deleted it. */
    public function quote(Seller $lodge, int $couponId, Money $total, int $customerId): ?CouponQuote
    {
        $coupon = $this->coupons->findForSeller($couponId, (int) $lodge->id);

        if ($coupon === null) {
            return null;
        }

        try {
            return new CouponQuote($coupon, $this->discount($coupon, $total, $customerId));
        } catch (CouponRejectedException $e) {
            return new CouponQuote($coupon, Money::zero(), $e->getMessage());
        }
    }

    /**
     * For PlaceLodgingBookingAction, under its lock on the store: the quote to
     * charge. The coupon is locked before the booking is written, so one being
     * stopped, changed or deleted at this moment is seen here or waits.
     *
     * @throws LodgingRefusedException on `coupon_code`
     */
    public function forStay(Seller $lodge, ?int $couponId, Money $total, int $customerId): ?CouponQuote
    {
        if ($couponId === null) {
            return null;
        }

        $coupon = $this->coupons->lockForRedemption($couponId);

        if ($coupon === null || (int) $coupon->seller_id !== (int) $lodge->id) {
            throw new LodgingRefusedException('This coupon is no longer available. Check the price and pay again.', 'coupon_code');
        }

        try {
            return new CouponQuote($coupon, $this->discount($coupon, $total, $customerId));
        } catch (CouponRejectedException $e) {
            throw $this->refusal($e);
        }
    }

    /**
     * Takes the use for the booking just written, in its transaction.
     *
     * @throws LodgingRefusedException on `coupon_code`
     */
    public function redeem(LodgingBooking $booking, ?CouponQuote $quote): void
    {
        if ($quote === null) {
            return;
        }

        try {
            $this->redeem->handle($booking, $quote);
        } catch (CouponRejectedException $e) {
            throw $this->refusal($e);
        }
    }

    /** @throws CouponRejectedException */
    private function discount(Coupon $coupon, Money $total, int $customerId): Money
    {
        $discount = $this->eligibility->discountFor($coupon, $total, $customerId, CouponAppliesTo::Services, 'booking');

        // With online payment off nothing can be paid, coupon or not; the booking says so itself.
        if ($this->payments->canCollect($total) && ! $this->payments->canCollect($total->subtract($discount))) {
            throw CouponRejectedException::leavesNothingToPayOnline();
        }

        return $discount;
    }

    private function refusal(CouponRejectedException $e): LodgingRefusedException
    {
        return new LodgingRefusedException($e->getMessage().' Remove the coupon to book without it.', 'coupon_code');
    }
}
