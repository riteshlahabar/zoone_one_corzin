<?php

declare(strict_types=1);

namespace App\Repositories;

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
            ->with('superCategory:id,name');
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

    public function categoryTree(int $superCategoryId): Collection
    {
        $all = Category::query()
            ->inVertical($superCategoryId)
            ->ordered()
            ->get();

        return $this->flatten($all->groupBy('parent_id'), null, 0);
    }

    public function activeCategoryOptions(int $superCategoryId): array
    {
        return Category::query()
            ->inVertical($superCategoryId)
            ->active()
            ->ordered()
            ->pluck('name', 'id')
            ->all();
    }

    public function categoryOptions(int $superCategoryId, ?int $excludeId = null): array
    {
        $excluded = [];

        if ($excludeId !== null) {
            $category = $this->findCategory($excludeId);
            // A category may never be re-parented under itself or its own descendants.
            $excluded = $category === null
                ? [$excludeId]
                : [$excludeId, ...$this->descendantIds($category)];
        }

        $options = [];

        foreach ($this->categoryTree($superCategoryId) as $category) {
            if (in_array($category->id, $excluded, true)) {
                continue;
            }

            $options[$category->id] = str_repeat('— ', (int) $category->tree_depth).$category->name;
        }

        return $options;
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
            'child categories' => $category->children()->count(),
            'sellers' => $category->sellers()->count(),
            'catalog items' => $category->items()->count(),
        ]);
    }

    public function descendantIds(Category $category): array
    {
        $ids = [];
        $frontier = [$category->id];

        // Iterative, so a deep tree never recurses into a stack overflow.
        while ($frontier !== []) {
            $frontier = Category::query()
                ->whereIn('parent_id', $frontier)
                ->pluck('id')
                ->all();

            $ids = [...$ids, ...$frontier];
        }

        return $ids;
    }

    /**
     * The storefront's verticals: the active typed rows (Product, Services,
     * Both) that hold at least one active root category, in display order.
     */
    private function storefrontSuperCategories(): Builder
    {
        return SuperCategory::query()
            ->active()
            ->whereNotNull('type')
            ->whereHas('rootCategories', fn (Builder $category) => $category->where('is_active', true))
            ->ordered();
    }

    /**
     * Depth-first flatten, tagging each row with tree_depth for indented display.
     *
     * @param  Collection<int|string, Collection<int, Category>>  $byParent
     * @return Collection<int, Category>
     */
    private function flatten(Collection $byParent, ?int $parentId, int $depth): Collection
    {
        $flat = collect();

        foreach ($byParent->get($parentId, collect()) as $category) {
            $category->tree_depth = $depth;
            $flat->push($category);
            $flat = $flat->concat($this->flatten($byParent, (int) $category->id, $depth + 1));
        }

        return $flat;
    }
}
