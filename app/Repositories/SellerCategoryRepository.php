<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Enums\ItemKind;
use App\Enums\SuperCategoryType;
use App\Models\Category;
use App\Models\Item;
use App\Models\SellerCategory;
use App\Repositories\Contracts\SellerCategoryRepositoryContract;
use Illuminate\Database\Eloquent\Builder;

final class SellerCategoryRepository implements SellerCategoryRepositoryContract
{
    public function queryForSeller(int $sellerId, ItemKind $kind): Builder
    {
        return SellerCategory::query()
            ->with('category:id,name')
            // Top-level rows only: a variant or package is not another item.
            ->withCount(['items' => fn (Builder $q) => $q->whereNull('parent_item_id')])
            ->where('seller_id', $sellerId)
            ->where('kind', $kind->value);
    }

    public function findOwned(int $id, int $sellerId, ?ItemKind $kind = null): ?SellerCategory
    {
        return SellerCategory::query()
            ->where('seller_id', $sellerId)
            ->when($kind !== null, fn (Builder $q) => $q->where('kind', $kind?->value))
            ->whereKey($id)
            ->first();
    }

    public function findByName(int $sellerId, ItemKind $kind, string $name): ?SellerCategory
    {
        return SellerCategory::query()
            ->where('seller_id', $sellerId)
            ->where('kind', $kind->value)
            ->where('name', trim($name))
            ->first();
    }

    public function nameTaken(int $sellerId, ItemKind $kind, string $name, ?int $ignoreId = null): bool
    {
        return SellerCategory::query()
            ->where('seller_id', $sellerId)
            ->where('kind', $kind->value)
            ->where('name', trim($name))
            ->when($ignoreId !== null, fn (Builder $q) => $q->whereKeyNot($ignoreId))
            ->exists();
    }

    public function options(int $sellerId, ItemKind $kind, ?int $alsoId = null): array
    {
        return SellerCategory::query()
            ->where('seller_id', $sellerId)
            ->where('kind', $kind->value)
            ->where(fn (Builder $q) => $q->where('is_active', true)
                ->when($alsoId !== null, fn (Builder $or) => $or->orWhere('id', $alsoId)))
            ->orderBy('sort_order')
            ->orderBy('name')
            ->pluck('name', 'id')
            ->all();
    }

    public function hasItems(SellerCategory $category): bool
    {
        return Item::query()->where('seller_category_id', $category->id)->exists();
    }

    public function linkableCategoryOptions(int $sellerId, ItemKind $kind): array
    {
        return $this->linkable($sellerId, $kind)->ordered()->pluck('name', 'id')->all();
    }

    public function isLinkable(int $sellerId, ItemKind $kind, int $categoryId): bool
    {
        return $this->linkable($sellerId, $kind)->whereKey($categoryId)->exists();
    }

    public function registeredCategoryOptions(int $sellerId): array
    {
        return Category::query()
            ->whereHas('sellers', fn (Builder $q) => $q->where('sellers.id', $sellerId))
            ->ordered()
            ->pluck('name', 'id')
            ->all();
    }

    public function categoryInUse(int $sellerId, int $categoryId): bool
    {
        return SellerCategory::query()->where('seller_id', $sellerId)->where('category_id', $categoryId)->exists()
            || Item::query()->where('seller_id', $sellerId)->where('category_id', $categoryId)->exists();
    }

    /** Registered by the store (category_seller), under a super-category of this kind or Both. */
    private function linkable(int $sellerId, ItemKind $kind): Builder
    {
        return Category::query()
            ->whereHas('sellers', fn (Builder $q) => $q->where('sellers.id', $sellerId))
            ->whereHas('superCategory', fn (Builder $q) => $q->whereIn('type', [
                $kind->value, SuperCategoryType::Both->value,
            ]));
    }
}
