<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\Models\Item;

/**
 * Admin's force out-of-stock, and its release.
 *
 * Separate from the seller's own flag on purpose: ToggleStockAction must not be
 * able to undo this, or "forced" would mean nothing. Status is left alone — a
 * withdrawn item stays published and simply does not sell.
 */
final class BlockItemStockAction
{
    public function handle(Item $item, bool $blocked = true): Item
    {
        $item->forceFill(['is_stock_blocked' => $blocked])->save();

        return $item->refresh();
    }
}
