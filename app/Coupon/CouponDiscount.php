<?php

declare(strict_types=1);

namespace App\Coupon;

use App\Enums\CouponType;
use App\Models\Coupon;
use App\Support\Money;

/**
 * How much a coupon takes off a basket's item subtotal. Integer paise only:
 * a percentage is applied with intdiv (rounded down, in the customer's
 * disfavour by under a paisa), then capped by the coupon's max discount, then
 * by the subtotal itself — a discount never exceeds the goods.
 */
final class CouponDiscount
{
    public static function on(Coupon $coupon, Money $subtotal): Money
    {
        $items = max(0, $subtotal->toPaise());

        $discount = $coupon->type === CouponType::Percent
            ? intdiv($items * (int) $coupon->percent_off, 100)
            : (int) $coupon->flat_off_paise;

        if ($coupon->type === CouponType::Percent && $coupon->max_discount_paise !== null) {
            $discount = min($discount, (int) $coupon->max_discount_paise);
        }

        return Money::fromPaise(max(0, min($discount, $items)));
    }
}
