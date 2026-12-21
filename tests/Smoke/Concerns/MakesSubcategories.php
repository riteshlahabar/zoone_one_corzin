<?php

declare(strict_types=1);

namespace Tests\Smoke\Concerns;

use App\Models\Category;
use App\Models\Seller;
use App\Models\SellingUnit;

/**
 * What the item form picks from admin's lists: a selling unit, and the
 * subcategory it shares with the service form (rules 10–12):
 * a child of the store's registered marketplace category. Defaults to
 * $this->store.
 *
 * Given a subcategory, the store is registered under its parent and the
 * subcategory comes back. Given a marketplace
 * category, the store is registered under it and a subcategory of it comes
 * back. A $name different from the category's makes (or finds) a sibling
 * subcategory of that name.
 */
trait MakesSubcategories
{
    private function ownCategory(Category $category, mixed $kind = null, ?Seller $store = null, ?string $name = null): Category
    {
        $store ??= $this->store;
        $root = $category->parent_id === null ? $category : Category::query()->findOrFail($category->parent_id);

        if ((int) $store->category_id !== (int) $root->id) {
            $store->forceFill(['category_id' => $root->id])->save();
        }

        $wanted = $name ?? ($category->parent_id === null ? 'General' : $category->name);

        if ($category->parent_id !== null && $wanted === $category->name) {
            return $category;
        }

        return Category::query()->firstOrCreate(
            ['parent_id' => $root->id, 'name' => $wanted],
            ['slug' => str($wanted)->slug().'-'.$root->id, 'sort_order' => 0, 'is_active' => true],
        );
    }

    /** A seeded selling unit, as the form posts it. */
    private function unitId(string $shortName): string
    {
        return (string) SellingUnit::query()->where('short_name', $shortName)->sole()->id;
    }
}
