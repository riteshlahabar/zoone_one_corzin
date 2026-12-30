<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Enums\BusinessType;
use App\Models\CatalogAttribute;
use App\Models\Category;
use App\Models\CommissionSlab;
use App\Models\Place;
use App\Models\Seller;
use App\Models\TraderDetail;
use App\Repositories\Contracts\CatalogRepositoryContract;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

final class CatalogRepository implements CatalogRepositoryContract
{
    public function marketplaceCategoryQuery(): Builder
    {
        return Category::query()->roots();
    }

    public function subcategoryQuery(): Builder
    {
        return Category::query()
            ->whereNotNull('parent_id')
            ->with(['parent:id,name,slug,business_type']);
    }

    public function marketplaceCategoryIdByName(string $name): ?int
    {
        $id = Category::query()->roots()->where('name', trim($name))->value('id');

        return $id === null ? null : (int) $id;
    }

    public function activeBusinessTypes(): Collection
    {
        return $this->publicDirectory()->map(fn (object $group): object => (object) [
            'type' => $group->type, 'id' => $group->id, 'slug' => $group->slug, 'name' => $group->name, 'image_path' => null,
        ]);
    }

    public function publicDirectory(): Collection
    {
        $roots = Category::query()
            ->roots()
            ->active()
            ->whereNotNull('business_type')
            ->ordered()
            ->withCount(['children' => fn (Builder $child) => $child->where('is_active', true)])
            ->get()
            ->groupBy(fn (Category $c): string => $c->business_type->shownAs()->value);

        return collect(BusinessType::cases())
            ->filter(fn (BusinessType $type): bool => $roots->has($type->value))
            ->map(fn (BusinessType $type): object => (object) [
                'type' => $type,
                'id' => $type->value,
                'slug' => $type->value,
                'name' => $type->label(),
                'image_path' => null,
                'rootCategories' => $roots->get($type->value),
            ])
            ->values();
    }

    public function businessTypeOptions(): array
    {
        return BusinessType::options();
    }

    public function rootCategoryOptions(): array
    {
        return Category::query()
            ->roots()
            ->ordered()
            ->get()
            // In the order of BusinessType's cases; A to Z inside each.
            ->sortBy(fn (Category $c): int => (int) array_search($c->business_type, BusinessType::cases(), true))
            ->mapWithKeys(fn (Category $c): array => [$c->id => ($c->business_type?->label() ?? 'No type').' › '.$c->name])
            ->all();
    }

    public function activeCategoryOptions(?BusinessType $type = null): array
    {
        return Category::query()
            ->roots()
            ->whereNotNull('business_type')
            ->when($type !== null, fn (Builder $q) => $q->where('business_type', $type->value))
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

    /**
     * Point 98: subcategories of every marketplace category the store may sell
     * in. With one category the names stay plain; with several each is shown
     * as "Category › Subcategory".
     */
    public function storeSubcategoryOptions(Seller $seller): array
    {
        $ids = $seller->marketplaceCategoryIds();

        if (count($ids) <= 1) {
            return $ids === [] ? [] : $this->subcategoryOptions($ids[0]);
        }

        return Category::query()->with('parent:id,name')->whereIn('parent_id', $ids)->active()->ordered()->get()
            ->sortBy(fn (Category $c): int => (int) array_search((int) $c->parent_id, $ids, true))
            ->mapWithKeys(fn (Category $c): array => [(int) $c->id => $c->parent->name.' › '.$c->name])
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
                // The sub-category strip on the listing: live branches only.
                'children' => fn (HasMany $children) => $children->active(),
            ])
            ->orderBy('id')
            ->first();
    }

    public function categorySlugExists(string $slug, ?int $ignoreId = null): bool
    {
        return Category::query()
            ->where('slug', $slug)
            ->when($ignoreId !== null, fn (Builder $q) => $q->whereKeyNot($ignoreId))
            ->exists();
    }

    public function categoryNameTaken(string $name, ?int $parentId, ?int $ignoreId = null): bool
    {
        return Category::query()
            ->where('name', trim($name))
            ->when(
                $parentId === null,
                fn (Builder $q) => $q->whereNull('parent_id'),
                fn (Builder $q) => $q->where('parent_id', $parentId),
            )
            ->when($ignoreId !== null, fn (Builder $q) => $q->whereKeyNot($ignoreId))
            ->exists();
    }

    public function categoryReferences(Category $category): array
    {
        return array_filter([
            'subcategories' => $category->children()->count(),
            'sellers' => $category->sellers()->count(),
            'catalog items' => $category->items()->count(),
            'attributes' => CatalogAttribute::query()->where('category_id', $category->id)->count(),
            'traders' => TraderDetail::query()->whereHas('dealsIn', fn (Builder $q) => $q->whereKey($category->id))->count(),
            'nearby places' => Place::query()->where('category_id', $category->id)->orWhere('subcategory_id', $category->id)->count(),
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
}
