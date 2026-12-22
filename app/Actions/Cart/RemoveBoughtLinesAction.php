<?php

declare(strict_types=1);

namespace App\Actions\Cart;

use App\Models\Cart;

/**
 * The last step of a placed order: the lines that became the order leave the
 * basket, and the unticked ones stay for later. When nothing is left the
 * basket goes too, so an empty store never sits in the basket list.
 *
 * A coupon used on the order is taken off what remains, so one coupon cannot
 * ride on a second order from the same basket.
 *
 * Runs inside PlaceOrderAction's transaction.
 */
final class RemoveBoughtLinesAction
{
    /** @param  list<int>  $lineIds  the cart lines the order was made from */
    public function handle(Cart $cart, array $lineIds, bool $couponUsed): void
    {
        $cart->lines()->whereKey($lineIds)->delete();

        if ($cart->lines()->doesntExist()) {
            $cart->delete();

            return;
        }

        if ($couponUsed) {
            $cart->forceFill(['coupon_id' => null]);
        }

        // save() writes updated_at with the coupon, or touch() alone.
        $cart->isDirty() ? $cart->save() : $cart->touch();
    }
}
