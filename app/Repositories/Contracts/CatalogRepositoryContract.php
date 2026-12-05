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

    /** Active verticals in display order, for select boxes. */
    public function activeSuperCategories(): Collection;

    /**
     * The public category directory: active verticals in display order, each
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

    /** Shared slabs a vertical can default to. @return array<int, string> id => label */
    public function commissionSlabOptions(): array;

    public function findSuperCategory(int $id): ?SuperCategory;

    public function findCategory(int $id): ?Category;

    public function superCategorySlugExists(string $slug, ?int $ignoreId = null): bool;

    public function categorySlugExists(string $slug, int $superCategoryId, ?int $ignoreId = null): bool;

    /** What blocks a guarded delete. @return array<string, int> label => count */
    public function superCategoryReferences(SuperCategory $superCategory): array;

    /** @return array<string, int> label => count */
    public function categoryReferences(Category $category): array;

    /** Every descendant id of a category, itself excluded. @return list<int> */
    public function descendantIds(Category $category): array;
}
