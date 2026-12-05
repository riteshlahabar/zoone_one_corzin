<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\Models\Item;

/**
 * The seller's own in-stock flag, flipped many times a day, so it is its own
 * use case rather than a field on a catalog form.
 *
 * It does not clear an admin block: Item::isSellable() reads both flags, so
 * marking a withdrawn item back in stock still sells nothing.
 */
final class ToggleStockAction
{
    public function handle(Item $item, ?bool $inStock = null): Item
    {
        $item->update(['is_in_stock' => $inStock ?? ! $item->is_in_stock]);

        return $item->refresh();
    }
}
