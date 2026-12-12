<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\CatalogAttribute;
use App\Models\Category;
use App\Models\CommissionSlab;
use App\Models\SuperCategory;
use App\Repositories\Contracts\CatalogRepositoryContract;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

final class CatalogRepository implements CatalogRepositoryContract
{
    public function superCategoryQuery(): Builder
    {
        return SuperCategory::query()
            ->withCount(['categories', 'sellers'])
            ->with('defaultCommissionSlab:id,name,rate_bps');
    }

    public function categoryQuery(): Builder
    {
        return Category::query()
            ->with(['superCategory:id,name', 'parent:id,name']);
    }

    public function activeSuperCategories(): Collection
    {
        return $this->storefrontSuperCategories()->get();
    }

    public function publicDirectory(): Collection
    {
        return $this->storefrontSuperCategories()
            ->with(['rootCategories' => function (HasMany $categories): void {
                $categories
                    ->active()
                    ->ordered()
                    ->withCount(['children' => fn (Builder $child) => $child->where('is_active', true)]);
            }])
            ->get();
    }

    public function superCategoryOptions(): array
    {
        return SuperCategory::query()
            ->ordered()
            ->pluck('name', 'id')
            ->all();
    }

    public function rootCategoryOptions(?int $excludeId = null): array
    {
        return Category::query()
            ->roots()
            ->with('superCategory:id,name')
            ->when($excludeId !== null, fn (Builder $q) => $q->whereKeyNot($excludeId))
            ->ordered()
            ->get()
            ->mapWithKeys(fn (Category $c): array => [$c->id => $c->superCategory?->name.' › '.$c->name])
            ->all();
    }

    public function activeCategoryOptions(int $superCategoryId): array
    {
        return Category::query()
            ->roots()
            ->inVertical($superCategoryId)
            ->active()
            ->ordered()
            ->pluck('name', 'id')
            ->all();
    }

    public function subcategoryOptions(int $categoryId): array
    {
        return Category::query()
            ->where('parent_id', $categoryId)
            ->active()
            ->ordered()
            ->pluck('name', 'id')
            ->all();
    }

    public function allSubcategoryOptions(): array
    {
        return Category::query()
            ->whereNotNull('categories.parent_id')
            ->join('categories as parents', 'parents.id', '=', 'categories.parent_id')
            ->orderBy('parents.name')->orderBy('categories.name')
            ->get(['categories.id', 'categories.name', 'parents.name as parent_name'])
            ->mapWithKeys(fn ($c) => [(int) $c->id => $c->parent_name.' › '.$c->name])
            ->all();
    }

    public function commissionSlabOptions(): array
    {
        return CommissionSlab::query()
            ->whereNull('seller_id')
            ->active()
            ->orderBy('name')
            ->get(['id', 'name', 'rate_bps'])
            ->mapWithKeys(fn (CommissionSlab $slab) => [
                $slab->id => $slab->name.' — '.$slab->ratePercent(),
            ])
            ->all();
    }

    public function findSuperCategory(int $id): ?SuperCategory
    {
        return SuperCategory::query()->find($id);
    }

    public function findCategory(int $id): ?Category
    {
        return Category::query()->find($id);
    }

    public function activeCategoryBySlug(string $slug): ?Category
    {
        return Category::query()
            ->active()
            ->where('slug', $slug)
            ->with([
                'superCategory:id,name,slug',
                // The sub-category strip on the listing: live branches only.
                'children' => fn (HasMany $children) => $children->active(),
            ])
            ->orderBy('id')
            ->first();
    }

    public function superCategorySlugExists(string $slug, ?int $ignoreId = null): bool
    {
        return SuperCategory::query()
            ->where('slug', $slug)
            ->when($ignoreId !== null, fn (Builder $q) => $q->whereKeyNot($ignoreId))
            ->exists();
    }

    public function categorySlugExists(string $slug, int $superCategoryId, ?int $ignoreId = null): bool
    {
        return Category::query()
            ->where('slug', $slug)
            ->inVertical($superCategoryId)
            ->when($ignoreId !== null, fn (Builder $q) => $q->whereKeyNot($ignoreId))
            ->exists();
    }

    public function categoryNameTaken(string $name, ?int $parentId, int $superCategoryId, ?int $ignoreId = null): bool
    {
        return Category::query()
            ->where('name', trim($name))
            ->when(
                $parentId === null,
                fn (Builder $q) => $q->whereNull('parent_id')->inVertical($superCategoryId),
                fn (Builder $q) => $q->where('parent_id', $parentId),
            )
            ->when($ignoreId !== null, fn (Builder $q) => $q->whereKeyNot($ignoreId))
            ->exists();
    }

    public function superCategoryReferences(SuperCategory $superCategory): array
    {
        return array_filter([
            'categories' => $superCategory->categories()->count(),
            'sellers' => $superCategory->sellers()->count(),
            'commission slabs' => $superCategory->commissionSlabs()->count(),
        ]);
    }

    public function categoryReferences(Category $category): array
    {
        return array_filter([
            'subcategories' => $category->children()->count(),
            'sellers' => $category->sellers()->count(),
            'catalog items' => $category->items()->count(),
            'attributes' => CatalogAttribute::query()->where('category_id', $category->id)->count(),
        ]);
    }

    public function descendantIds(Category $category): array
    {
        // Two levels only (rule 11): a category's descendants are its children.
        return Category::query()
            ->where('parent_id', $category->id)
            ->pluck('id')
            ->map(fn ($id): int => (int) $id)
            ->all();
    }

    private function storefrontSuperCategories(): Builder
    {
        return SuperCategory::query()
            ->active()
            ->whereNotNull('type')
            ->whereHas('rootCategories', fn (Builder $category) => $category->where('is_active', true))
            ->ordered();
    }
}
