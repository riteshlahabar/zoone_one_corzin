<?php

declare(strict_types=1);

namespace App\Actions\Cart;

use App\Models\Cart;
use App\Models\CartLine;

/**
 * Tick or untick what the customer is buying in the next checkout — one line,
 * or every line of one store's basket. The tick is stored on the line, so the
 * cart, checkout and PlaceOrderAction all read the same choice from the
 * database and never from the browser.
 *
 * The line or cart must come from CartRepository's customer-scoped lookups.
 */
final class SelectCartLinesAction
{
    public function line(CartLine $line, bool $selected): void
    {
        $line->update(['selected' => $selected]);
    }

    public function basket(Cart $cart, bool $selected): void
    {
        $cart->lines()->update(['selected' => $selected]);
    }
}
