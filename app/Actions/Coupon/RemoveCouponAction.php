<?php

declare(strict_types=1);

namespace App\Actions\Coupon;

use App\Models\Cart;

/** Takes the coupon off a basket. The cart must be the customer's own. */
final class RemoveCouponAction
{
    public function handle(Cart $cart): void
    {
        $cart->forceFill(['coupon_id' => null])->save();
    }
}
