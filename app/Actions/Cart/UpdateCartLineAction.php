<?php

declare(strict_types=1);

namespace App\Actions\Cart;

use App\Exceptions\CartLineDeniedException;
use App\Models\Cart;
use App\Models\CartLine;
use App\Support\OrderQuantityLimit;

/**
 * Change how many of one line.
 *
 * The line must have been loaded through CartRepository::findLineForCustomer(),
 * which is the only lookup that proves it belongs to the signed-in customer.
 * Zero is not a quantity — RemoveCartLineAction is the way out of the basket,
 * so a stray 0 from a number input cannot silently empty a cart.
 */
final class UpdateCartLineAction
{
    /** @throws CartLineDeniedException */
    public function handle(CartLine $line, int $quantity): Cart
    {
        if ($quantity < 1 || $quantity > CartLine::MAX_QUANTITY) {
            throw CartLineDeniedException::quantityOutOfRange($quantity);
        }

        $item = $line->item;

        if ($item !== null && OrderQuantityLimit::exceedsSellerCap($item, $quantity)) {
            throw CartLineDeniedException::overOrderLimit($item, OrderQuantityLimit::for($item));
        }

        if ($item !== null && ! $item->hasStockFor($quantity)) {
            throw CartLineDeniedException::notEnoughStock($item);
        }

        $line->update(['quantity' => $quantity]);

        $cart = $line->cart;
        $cart->touch();

        return $cart->refresh()->load('lines.item');
    }
}
