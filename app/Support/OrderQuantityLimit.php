<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\CartLine;
use App\Models\Item;

/**
 * How many of one item fit in one order: the seller's own cap
 * (items.max_per_order, a variant falling back to its product) or, with no
 * cap, the marketplace ceiling CartLine::MAX_QUANTITY. The cart actions and
 * PlaceOrderAction all ask here, so the basket and checkout cannot disagree.
 */
final class OrderQuantityLimit
{
    public static function for(Item $item): int
    {
        $cap = $item->orderCap();

        return $cap === null ? CartLine::MAX_QUANTITY : max(1, min($cap, CartLine::MAX_QUANTITY));
    }

    /** Whether the seller's cap (not the marketplace ceiling) refuses this many. */
    public static function exceedsSellerCap(Item $item, int $quantity): bool
    {
        $cap = $item->orderCap();

        return $cap !== null && $quantity > $cap;
    }
}
