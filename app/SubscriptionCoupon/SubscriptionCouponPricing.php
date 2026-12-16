<?php

declare(strict_types=1);

namespace App\SubscriptionCoupon;

use App\Enums\CouponType;
use App\Exceptions\SubscriptionCouponRejectedException;
use App\Models\SubscriptionCoupon;
use App\Support\Money;

/**
 * What a plan coupon takes off a plan. Integer paise only: a percentage is
 * rounded down, then capped by the coupon's maximum, then by the price.
 *
 * A plan's price is final — ZooneOne adds no GST to it — so the discount is
 * simply taken off that price.
 *
 * No gateway takes less than ₹1.00. A total of exactly zero skips the gateway;
 * a total between the two is raised to ₹1.00 by lowering the discount.
 */
final class SubscriptionCouponPricing
{
    public const SMALLEST_PAYMENT_PAISE = 100;

    /** @throws SubscriptionCouponRejectedException */
    public static function quote(SubscriptionCoupon $coupon, Money $planPrice): SubscriptionCouponQuote
    {
        $price = $planPrice->toPaise();
        $discount = min($price, self::offered($coupon, $price));
        $left = $price - $discount;
        $trimmed = $left > 0 && $left < self::SMALLEST_PAYMENT_PAISE;

        if ($trimmed) {
            $discount = $price - self::SMALLEST_PAYMENT_PAISE;
        }

        if ($discount <= 0) {
            throw SubscriptionCouponRejectedException::takesNothingOff();
        }

        return new SubscriptionCouponQuote($coupon, $planPrice, Money::fromPaise($discount), $trimmed);
    }

    private static function offered(SubscriptionCoupon $coupon, int $price): int
    {
        if ($coupon->type === CouponType::Flat) {
            return (int) $coupon->flat_off_paise;
        }

        $discount = intdiv($price * (int) $coupon->percent_off, 100);

        return $coupon->max_discount_paise === null ? $discount : min($discount, (int) $coupon->max_discount_paise);
    }
}
