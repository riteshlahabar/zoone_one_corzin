<?php

declare(strict_types=1);

namespace App\Actions\Seller;

use App\Enums\SellerEvent;
use App\Models\Category;
use App\Models\Item;
use App\Models\Seller;
use App\Models\User;
use InvalidArgumentException;

/**
 * Requirements 3.4–3.9 and answer 8: the seller adds or removes existing
 * marketplace categories of the store's business type. The main category
 * stays (it fixes the business type). A category that still has listings
 * cannot be removed until they are moved or removed, so no listing or order
 * history is left pointing at a category the store no longer has.
 */
final class UpdateStoreCategoriesAction
{
    public function add(Seller $store, int $categoryId, User $by): Seller
    {
        $category = Category::query()->whereKey($categoryId)->whereNull('parent_id')->where('is_active', true)->first();

        if ($category === null || $category->business_type !== $store->businessType()) {
            throw new InvalidArgumentException('Choose an active category of this store\'s business type.');
        }

        if (in_array($categoryId, $store->marketplaceCategoryIds(), true)) {
            throw new InvalidArgumentException('This store already sells in that category.');
        }

        $store->extraCategories()->attach($categoryId);
        app(RecordSellerEventAction::class)->handle((int) $store->id, SellerEvent::StoreCategoriesChanged, $by, null, ['added' => $category->name]);

        return $store->refresh();
    }

    public function remove(Seller $store, int $categoryId, User $by): Seller
    {
        if ((int) $store->category_id === $categoryId) {
            throw new InvalidArgumentException('The main category cannot be removed.');
        }

        if (! $store->extraCategories()->whereKey($categoryId)->exists()) {
            throw new InvalidArgumentException('This store does not sell in that category.');
        }

        $listings = Item::query()->where('seller_id', $store->id)
            ->whereHas('category', fn ($c) => $c->where('parent_id', $categoryId))
            ->count();

        if ($listings > 0) {
            throw new InvalidArgumentException("This category still has {$listings} ".str('listing')->plural($listings).'. Move them to another category or remove them first.');
        }

        $name = (string) Category::query()->whereKey($categoryId)->value('name');
        $store->extraCategories()->detach($categoryId);
        app(RecordSellerEventAction::class)->handle((int) $store->id, SellerEvent::StoreCategoriesChanged, $by, null, ['removed' => $name]);

        return $store->refresh();
    }
}
