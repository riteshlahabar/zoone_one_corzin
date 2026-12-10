<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\Actions\Catalog\Data\VariantData;
use App\Models\Item;
use App\Support\ItemSlug;
use InvalidArgumentException;

/**
 * Create or update one variant of a product — the same product in another
 * size or pack, with its own price, SKU and stock.
 *
 * A variant is a child item row: name, store and category always come from
 * the product, so a cart line and an order line read "Tomatoes · 2 kg" with
 * no extra columns, and stock, cart and checkout work on it unchanged.
 */
final class SaveItemVariantAction
{
    public function __construct(private readonly ItemSlug $slugs) {}

    public function handle(Item $product, VariantData $data, ?Item $variant = null): Item
    {
        if ($product->parent_item_id !== null) {
            throw new InvalidArgumentException('A variant cannot have variants of its own.');
        }

        if ($variant !== null && (int) $variant->parent_item_id !== (int) $product->id) {
            throw new InvalidArgumentException('That variant belongs to another product.');
        }

        $attributes = [
            'unit_label' => $data->label,
            'price_paise' => $data->price->toPaise(),
            'sku' => $data->sku,
            'stock_qty' => $data->stockQty,
            'is_in_stock' => $data->isInStock,
        ];

        if ($variant !== null) {
            $variant->update($attributes);

            return $variant->refresh();
        }

        $variant = new Item([
            ...$attributes,
            'seller_id' => $product->seller_id,
            'category_id' => $product->category_id,
            'seller_category_id' => $product->seller_category_id,
            'parent_item_id' => $product->id,
            'name' => $product->name,
            'slug' => $this->slugs->free($product->slug.'-'.$data->label, (int) $product->seller_id),
        ]);

        // Moderation follows the product: a variant is live when its product is.
        $variant->forceFill(['status' => $product->status->value])->save();

        return $variant->refresh();
    }
}
