<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\Models\Item;

/**
 * Keeps a product's variants in step with it after the product is saved:
 * same name, same category, same moderation status. Called by the seller
 * item form for product stores only — a service's package tiers have their
 * own names and must never be renamed after the service.
 */
final class SyncItemVariantsAction
{
    public function handle(Item $product): void
    {
        // A plain where, not variants(): an UPDATE with ORDER BY is not portable.
        Item::query()->where('parent_item_id', $product->id)->update([
            'name' => $product->name,
            'category_id' => $product->category_id,
            'seller_category_id' => $product->seller_category_id,
        ]);

        $product->variants()->get()->each(
            fn (Item $variant) => $variant->forceFill(['status' => $product->status->value])->save(),
        );
    }
}
