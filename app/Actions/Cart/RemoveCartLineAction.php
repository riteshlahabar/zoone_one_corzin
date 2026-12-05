<?php

declare(strict_types=1);

namespace App\Actions\Cart;

use App\Models\Cart;
use App\Models\CartLine;
use Illuminate\Support\Facades\DB;

/**
 * Take one line out of the basket, and the basket with it when that was the
 * last line: an empty cart is not a basket the customer is holding, and
 * leaving one behind would put an empty store in their basket list.
 *
 * Returns the cart it emptied, so the screen can still name the store it just
 * cleared. The row is gone; the object is not.
 */
final class RemoveCartLineAction
{
    public function handle(CartLine $line): Cart
    {
        return DB::transaction(function () use ($line): Cart {
            $cart = $line->cart;

            $line->delete();

            if ($cart->lines()->doesntExist()) {
                $cart->delete();

                return $cart;
            }

            $cart->touch();

            return $cart->refresh()->load('lines.item');
        });
    }
}
