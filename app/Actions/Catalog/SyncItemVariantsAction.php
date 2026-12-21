<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\Models\Item;
use App\Support\Money;

/**
 * Keeps a product's variation rows in step with it: name, subcategory and
 * status. A Variable product's own row carries no price, stock or SKU a
 * seller enters: its price is kept at its cheapest variation (for listing
 * and sorting) and its own stock at 0, so only variations sell.
 */
final class SyncItemVariantsAction
{
    public function handle(Item $product): void
    {
        // A plain where, not variants(): an UPDATE with ORDER BY is not portable.
        Item::query()->where('parent_item_id', $product->id)->update([
            'name' => $product->name,
            'category_id' => $product->category_id,
        ]);

        $product->variants()->get()->each(
            fn (Item $variant) => $variant->forceFill(['status' => $product->status->value])->save(),
        );

        if ($product->isVariable()) {
            $product->forceFill([
                'price_paise' => Money::fromDecimal(Item::query()->where('parent_item_id', $product->id)->min('selling_price') ?? 0)->toPaise(),
                'compare_at_price_paise' => null,
                'sku' => null,
                'stock_qty' => 0,
                'is_in_stock' => true,
                'unit_label' => '',
                'unit_quantity' => null,
                'selling_unit_id' => null,
            ])->save();
        }
    }
}
