<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\Actions\Catalog\Data\ItemData;
use App\Enums\BusinessType;
use App\Enums\ItemKind;
use App\Enums\ProductType;
use App\Models\Category;
use App\Models\Item;
use App\Models\Seller;
use App\Repositories\Contracts\ItemRepositoryContract;
use App\Support\SellerItemKinds;
use InvalidArgumentException;

/**
 * Create or update one catalog row. Create and update share every rule here,
 * so they are one use case rather than two classes that drift apart.
 *
 * Status is never touched: a new row is a Draft; PublishOwnItemAction or a moderation action
 * moves it on. Kind (product or service) is written only when the caller sets
 * it; a new row without one is a product, the column's default.
 */
final class UpsertItemAction
{
    public function handle(ItemData $data, ?Item $item = null): Item
    {
        $seller = Seller::query()->with('category.parent')->findOrFail($data->sellerId);

        $attributes = $data->toAttributes();

        $this->assertSubcategoryOfStore((int) $attributes['category_id'], $seller);
        $this->assertKindSoldByStore($data, $seller, $item);

        // Veg / non-veg / egg belongs to Food stores only (decision #51).
        // Elsewhere a posted value is dropped, never stored.
        if ($seller->businessType() !== BusinessType::Food) {
            unset($attributes['food_type']);
        }

        $this->assertPricesAndSku($attributes, $item);

        // Only a product can be variable; a service is always simple.
        if (($attributes['kind'] ?? $item?->kind) === ItemKind::Service) {
            $attributes['product_type'] = ProductType::Simple;
        }

        if ($item === null) {
            return Item::query()->create($attributes);
        }

        $item->update($attributes);

        // Variants and packages are filed where their product or service is.
        Item::query()->where('parent_item_id', $item->id)->update(['category_id' => $item->category_id]);

        return $item->refresh();
    }

    /**
     * Every product or service is filed under an admin subcategory of the
     * store's own marketplace category (rules 10–12). Checked here, not only
     * on the form, so no screen or import can file one anywhere else.
     */
    private function assertSubcategoryOfStore(int $categoryId, Seller $seller): void
    {
        $category = Category::query()->find($categoryId);

        if ($seller->category_id === null
            || $category === null
            || (int) $category->parent_id !== (int) $seller->category_id) {
            throw new InvalidArgumentException(
                'Choose a subcategory of this store\'s own marketplace category.'
            );
        }
    }

    /**
     * Checked here as well as on the forms: the selling price is never above
     * the original price, and a SKU is unique within the store (decision 9).
     *
     * @param  array<string, mixed>  $attributes
     */
    private function assertPricesAndSku(array $attributes, ?Item $item): void
    {
        $original = $attributes['compare_at_price_paise'] ?? null;
        if ($original !== null && ($attributes['kind'] ?? $item?->kind) !== ItemKind::Service
            && (int) $attributes['price_paise'] > (int) $original) {
            throw new InvalidArgumentException('The selling price cannot be more than the original price.');
        }

        $sku = $attributes['sku'] ?? null;
        if ($sku !== null && app(ItemRepositoryContract::class)->skuTaken((string) $sku, (int) $attributes['seller_id'], $item?->id)) {
            throw new InvalidArgumentException('Another product or variation of your store already uses this SKU.');
        }
    }

    /**
     * A Product store cannot add a service, nor a Services store a product.
     * An edit that keeps the row's existing kind is always allowed, so a row
     * listed before a store changed type can still be corrected.
     */
    private function assertKindSoldByStore(ItemData $data, Seller $seller, ?Item $item): void
    {
        $kind = $data->kind();

        if ($kind === null || ($item !== null && $item->kind === $kind)) {
            return;
        }

        if (! SellerItemKinds::allows($seller, $kind)) {
            throw new InvalidArgumentException(
                'This store cannot list a '.strtolower($kind->label()).'.'
            );
        }
    }
}
