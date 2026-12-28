<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\Category;
use App\Models\Seller;

/**
 * Where a store may file a product, dish or service: the one rule for the
 * seller's forms, the imports and ZooneOne's approval (owner, 28-12-2026).
 *
 * In an admin subcategory of one of the store's own marketplace categories
 * (rules 10–12, point 98) or, a subcategory being optional, directly in the
 * store's main category. A product with variations needs a subcategory: the
 * options they are made of belong to it.
 */
final class ItemFiling
{
    /** What an item is saved with: the chosen subcategory, else the store's main category (0 when it has none). */
    public static function categoryId(Seller $store, mixed $subcategoryId): int
    {
        return is_numeric($subcategoryId) && (int) $subcategoryId > 0 ? (int) $subcategoryId : (int) $store->category_id;
    }

    public static function allows(Seller $store, int $categoryId): bool
    {
        $category = Category::query()->find($categoryId);

        return $category !== null && ($category->parent_id === null
            ? (int) $category->id === (int) $store->category_id
            : in_array((int) $category->parent_id, $store->marketplaceCategoryIds(), true));
    }

    public static function hasSubcategory(int $categoryId): bool
    {
        return Category::query()->whereKey($categoryId)->whereNotNull('parent_id')->exists();
    }

    /** The one text for it, wherever a variation is refused. */
    public static function variationsNeedSubcategory(bool $food): string
    {
        return $food
            ? 'Portions, such as Half and Full, depend on the subcategory. Please choose a subcategory to add portions.'
            : 'Size, colour and other options depend on the subcategory. Please choose a subcategory to add variations.';
    }
}
