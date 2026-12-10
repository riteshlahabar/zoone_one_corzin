<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\Actions\Catalog\Data\ItemData;
use App\Enums\ItemKind;
use App\Models\Category;
use App\Models\Item;
use App\Models\Seller;
use App\Repositories\Contracts\SellerCategoryRepositoryContract;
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
    public function __construct(private readonly SellerCategoryRepositoryContract $sellerCategories) {}

    public function handle(ItemData $data, ?Item $item = null): Item
    {
        $seller = Seller::query()->with('superCategory')->findOrFail($data->sellerId);

        $attributes = $data->toAttributes();

        if ($data->sellerCategoryId() !== null) {
            $attributes['category_id'] = $this->linkedCategoryId($data, $item);
        }

        $this->assertCategoryStockedByStore((int) $attributes['category_id'], $seller);
        $this->assertKindSoldByStore($data, $seller, $item);

        // Food type belongs only to a super-category whose admin switched it
        // on. Elsewhere a posted value is dropped, never stored.
        if (! $seller->superCategory?->uses_food_type) {
            unset($attributes['food_type']);
        }

        if ($item === null) {
            return Item::query()->create($attributes);
        }

        $item->update($attributes);

        // Variants and packages are filed where their product or service is.
        if ($data->sellerCategoryId() !== null) {
            Item::query()->where('parent_item_id', $item->id)->update([
                'seller_category_id' => $item->seller_category_id,
                'category_id' => $item->category_id,
            ]);
        }

        return $item->refresh();
    }

    /**
     * An item must sit in a category of the store's own vertical. Without this a
     * food stall could list a row under Medicine and bypass that vertical's rules.
     */
    private function assertCategoryStockedByStore(int $categoryId, Seller $seller): void
    {
        $category = Category::query()->findOrFail($categoryId);

        if ((int) $category->super_category_id !== (int) $seller->super_category_id) {
            throw new InvalidArgumentException(
                'That category belongs to a different super category than this store.'
            );
        }
    }

    /**
     * The chosen store category must be this store's own and of the item's
     * kind; the item then takes its linked admin category, so listing,
     * commission and GST keep reading category_id.
     */
    private function linkedCategoryId(ItemData $data, ?Item $item): int
    {
        $kind = $data->kind() ?? $item?->kind ?? ItemKind::Product;
        $chosen = $this->sellerCategories->findOwned((int) $data->sellerCategoryId(), $data->sellerId, $kind);

        if ($chosen === null) {
            throw new InvalidArgumentException('That category is not one of your own '.strtolower($kind->label()).' categories.');
        }

        return (int) $chosen->category_id;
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
