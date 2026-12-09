<?php

declare(strict_types=1);

namespace App\Actions\Order;

use App\Models\Item;
use App\Models\Order;

/**
 * Puts an order's quantities back when it ends without being delivered —
 * rejected by the seller or cancelled. Both are terminal moves, made once,
 * so the count is restored once. Uncounted items are skipped.
 */
final class RestoreOrderStockAction
{
    public function handle(Order $order): void
    {
        foreach ($order->lines()->get() as $line) {
            Item::query()
                ->whereKey($line->item_id)
                ->whereNotNull('stock_qty')
                ->increment('stock_qty', (int) $line->quantity);
        }
    }
}
