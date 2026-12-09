<?php

declare(strict_types=1);

namespace App\Actions\Order;

use App\Exceptions\CheckoutBlockedException;
use App\Models\Item;
use App\Models\Order;

/**
 * Takes a placed order's quantities off the counted items it was built from.
 *
 * Runs inside PlaceOrderAction's transaction and locks each item row, so two
 * customers buying the last one at the same moment cannot both succeed — the
 * second sees how many are left and the whole order rolls back.
 * Uncounted items (stock_qty null) are skipped.
 */
final class DeductOrderStockAction
{
    /** @throws CheckoutBlockedException */
    public function handle(Order $order): void
    {
        foreach ($order->lines as $line) {
            $item = Item::query()->whereKey($line->item_id)->lockForUpdate()->first();

            if ($item === null || $item->stock_qty === null) {
                continue;
            }

            if (! $item->hasStockFor((int) $line->quantity)) {
                throw CheckoutBlockedException::notEnoughStock($item->name, (int) $item->stock_qty);
            }

            $item->decrement('stock_qty', (int) $line->quantity);
        }
    }
}
