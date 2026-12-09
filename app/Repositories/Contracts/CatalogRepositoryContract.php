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

    /** Categories of one vertical, flattened depth-first with indented labels. */
    public function categoryTree(int $superCategoryId): Collection;

    /** @return array<int, string> id => indented name, for a parent select box. */
    public function categoryOptions(int $superCategoryId, ?int $excludeId = null): array;

    /** @return array<int, string> id => name, the active categories of one super-category, in display order. */
    public function activeCategoryOptions(int $superCategoryId): array;

    /** Shared slabs a vertical can default to. @return array<int, string> id => label */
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

    /** What blocks a guarded delete. @return array<string, int> label => count */
    public function superCategoryReferences(SuperCategory $superCategory): array;

    /** @return array<string, int> label => count */
    public function categoryReferences(Category $category): array;

    /** Every descendant id of a category, itself excluded. @return list<int> */
    public function descendantIds(Category $category): array;
}
