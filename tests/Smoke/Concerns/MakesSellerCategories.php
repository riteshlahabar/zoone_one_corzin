<?php

declare(strict_types=1);

namespace Tests\Smoke\Concerns;

use App\Enums\ItemKind;
use App\Models\Category;
use App\Models\Seller;
use App\Models\SellerCategory;

/**
 * A store's own category linked to an admin category, with that admin
 * category registered for the store (category_seller) — what the item and
 * service forms now pick from. Defaults to $this->store.
 */
trait MakesSellerCategories
{
    private function ownCategory(Category $category, ItemKind $kind = ItemKind::Product, ?Seller $store = null, ?string $name = null): SellerCategory
    {
        $store ??= $this->store;
        $store->categories()->syncWithoutDetaching([$category->id]);

        return SellerCategory::query()->firstOrCreate(
            ['seller_id' => $store->id, 'kind' => $kind->value, 'name' => $name ?? $category->name],
            ['category_id' => $category->id, 'sort_order' => 0, 'is_active' => true],
        );
    }
}
