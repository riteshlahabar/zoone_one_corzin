<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Enums\BusinessType;
use App\Models\Category;
use App\Models\Seller;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Taxonomy queries. Actions and Livewire screens depend on this interface,
 * never on a concrete repository.
 */
interface CatalogRepositoryContract
{
    /** The top level only. */
    public function marketplaceCategoryQuery(): Builder;

    /** The second level only, each with its marketplace category. */
    public function subcategoryQuery(): Builder;

    /** Null when no marketplace category has that name (a subcategory's name does not count). */
    public function marketplaceCategoryIdByName(string $name): ?int;

    /** The groups of publicDirectory() without their categories: objects with type, id, slug, name. */
    public function activeBusinessTypes(): Collection;

    /**
     * The public category directory, grouped by business type (Product, Food,
     * Service): one object per type with its active marketplace categories
     * (`rootCategories`, children counted). A type under another one has no
     * group of its own: Lodging and Petrol Pump are in Service. Inactive rows
     * never leave this method, so the storefront cannot show one.
     */
    public function publicDirectory(): Collection;

    /** @return array<string, string> business type => label, for a select box. */
    public function businessTypeOptions(): array;

    /**
     * Every marketplace (top-level) category, labelled "Business type › Name",
     * for a select box. @return array<int, string>
     */
    public function rootCategoryOptions(): array;

    /** @return array<int, string> id => name, active marketplace categories (of one business type when given). */
    public function activeCategoryOptions(?BusinessType $type = null): array;

    /** @return array<int, string> id => name, the active subcategories of one marketplace category, in display order. */
    public function subcategoryOptions(int $categoryId): array;

    /** Shared slabs a vertical can default to. @return array<int, string> id => label */
    /** @return array<int, string> Every subcategory, labelled "Category › Subcategory". */
    public function allSubcategoryOptions(): array;

    public function commissionSlabOptions(): array;

    public function findCategory(int $id): ?Category;

    /**
     * The category a public `/c/{category}` URL names, with its vertical and
     * its active children for the sub-category strip.
     *
     * Switched-off branches come back null so the listing 404s instead of
     * publishing a category admin has taken down. Slugs are unique.
     */
    public function activeCategoryBySlug(string $slug): ?Category;

    public function categorySlugExists(string $slug, ?int $ignoreId = null): bool;

    /**
     * A subcategory name is unique inside its marketplace category; a
     * marketplace category name is unique among marketplace categories.
     */
    public function categoryNameTaken(string $name, ?int $parentId, ?int $ignoreId = null): bool;

    /** @return array<string, int> label => count */
    public function categoryReferences(Category $category): array;

    /** Every subcategory id of a category (none for a subcategory). @return list<int> */
    public function descendantIds(Category $category): array;

    /** @return array<int, string> Subcategories of every marketplace category the store sells in (point 98). */
    public function storeSubcategoryOptions(Seller $seller): array;
}
