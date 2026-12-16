<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\Enums\ItemKind;
use App\Models\Item;
use Illuminate\Support\Facades\DB;

/**
 * The seller's own in-stock flag, flipped many times a day, so it is its own
 * use case rather than a field on a catalog form.
 *
 * On a product with variations or portions it moves every one of them: those
 * are the rows customers buy, so the product's own flag alone stops nothing.
 *
 * It does not clear an admin block: Item::isSellable() reads both flags, so
 * marking a withdrawn item back in stock still sells nothing.
 */
final class ToggleStockAction
{
    public function handle(Item $item, ?bool $inStock = null): Item
    {
        $inStock ??= ! $item->isMarkedInStock();

        DB::transaction(function () use ($item, $inStock): void {
            $item->update(['is_in_stock' => $inStock]);

            // A service's packages keep their own switch; the service's covers them.
            if ($item->kind === ItemKind::Product) {
                $item->variants()->get()->each(fn (Item $option) => $option->update(['is_in_stock' => $inStock]));
            }
        });

        return $item->refresh();
    }
}
