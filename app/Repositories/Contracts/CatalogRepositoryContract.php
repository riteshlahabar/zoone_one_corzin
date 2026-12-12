<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Models\Category;
use App\Models\SuperCategory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Taxonomy queries. Actions and Livewire screens depend on this interface,
 * never on a concrete repository.
 */
interface CatalogRepositoryContract
{
    /** Query for a list screen to sort, filter and paginate. */
    public function superCategoryQuery(): Builder;

    public function categoryQuery(): Builder;

    /** Storefront verticals: active typed rows holding an active root category, in display order. */
    public function activeSuperCategories(): Collection;

    /**
     * The public category directory: active typed super-categories holding an
     * active root category, in display order, each
     * with its active root categories eager-loaded and counted. Inactive rows
     * never leave this method, so the storefront cannot show one.
     */
    public function publicDirectory(): Collection;

    /** @return array<int, string> id => name, for a select box. */
    public function superCategoryOptions(): array;

    /**
     * Every marketplace (top-level) category, labelled "Super category › Name",
     * for the subcategory parent select. @return array<int, string>
     */
    public function rootCategoryOptions(?int $excludeId = null): array;

    /** @return array<int, string> id => name, the active marketplace categories of one super-category, in display order. */
    public function activeCategoryOptions(int $superCategoryId): array;

    /** @return array<int, string> id => name, the active subcategories of one marketplace category, in display order. */
    public function subcategoryOptions(int $categoryId): array;

    /** Shared slabs a vertical can default to. @return array<int, string> id => label */
    /** @return array<int, string> Every subcategory, labelled "Category › Subcategory". */
    public function allSubcategoryOptions(): array;

    public function commissionSlabOptions(): array;

    public function findSuperCategory(int $id): ?SuperCategory;

    public function findCategory(int $id): ?Category;

    /**
     * The category a public `/c/{category}` URL names, with its vertical and
     * its active children for the sub-category strip.
     *
     * Switched-off branches come back null so the listing 404s instead of
     * publishing a category admin has taken down. A slug is unique inside one
     * vertical only, so a slug shared across verticals resolves to the oldest
     * row — stable, and the same page every time.
     */
    public function activeCategoryBySlug(string $slug): ?Category;

    public function superCategorySlugExists(string $slug, ?int $ignoreId = null): bool;

    public function categorySlugExists(string $slug, int $superCategoryId, ?int $ignoreId = null): bool;

    /**
     * A subcategory name is unique inside its marketplace category; a
     * marketplace category name is unique inside its super-category.
     */
    public function categoryNameTaken(string $name, ?int $parentId, int $superCategoryId, ?int $ignoreId = null): bool;

    /** What blocks a guarded delete. @return array<string, int> label => count */
    public function superCategoryReferences(SuperCategory $superCategory): array;

    /** @return array<string, int> label => count */
    public function categoryReferences(Category $category): array;

    /** Every subcategory id of a category (none for a subcategory). @return list<int> */
    public function descendantIds(Category $category): array;
}
