<?php

declare(strict_types=1);

namespace App\Actions\Coupon;

use App\Actions\Coupon\Data\CouponData;
use App\Models\Coupon;

/**
 * A seller creating or editing one of their own coupons.
 *
 * The store id is the caller's CurrentStore, never a posted value; the one
 * other caller is CreateStoreCouponAction, which checks for an admin. An
 * edited coupon must already belong to that store. A coupon an admin has
 * blocked stays switched off whatever the seller sends.
 */
final class SaveCouponAction
{
    public function handle(int $sellerId, CouponData $data, ?Coupon $existing = null): Coupon
    {
        abort_if($existing !== null && (int) $existing->seller_id !== $sellerId, 404);

        $attributes = $data->toAttributes();

        if ($existing?->isBlocked()) {
            $attributes['is_active'] = false;
        }

        $coupon = $existing ?? new Coupon(['seller_id' => $sellerId]);
        $coupon->fill($attributes)->save();

        return $coupon;
    }
}
