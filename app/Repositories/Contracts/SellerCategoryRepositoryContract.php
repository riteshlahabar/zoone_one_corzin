<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Enums\ItemKind;
use App\Models\SellerCategory;
use Illuminate\Database\Eloquent\Builder;

/**
 * A store's own categories. Every method takes the seller id, so no caller
 * can reach another store's row by id or by name.
 */
interface SellerCategoryRepositoryContract
{
    /** One store's categories of one kind, with the linked admin category and an items count. */
    public function queryForSeller(int $sellerId, ItemKind $kind): Builder;

    /** Null unless the row is this store's (and of this kind, when given). */
    public function findOwned(int $id, int $sellerId, ?ItemKind $kind = null): ?SellerCategory;

    public function findByName(int $sellerId, ItemKind $kind, string $name): ?SellerCategory;

    public function nameTaken(int $sellerId, ItemKind $kind, string $name, ?int $ignoreId = null): bool;

    /**
     * id => name of the store's active categories of a kind, in sort order.
     * $alsoId keeps an item's current, since-deactivated category listed.
     *
     * @return array<int, string>
     */
    public function options(int $sellerId, ItemKind $kind, ?int $alsoId = null): array;

    /** Whether any item (variants and packages included) is filed under it. */
    public function hasItems(SellerCategory $category): bool;

    /**
     * id => name of the admin categories the store registered for, whose
     * super-category allows this kind: what a seller category may link to.
     *
     * @return array<int, string>
     */
    public function linkableCategoryOptions(int $sellerId, ItemKind $kind): array;

    public function isLinkable(int $sellerId, ItemKind $kind, int $categoryId): bool;

    /** @return array<int, string> id => name of the admin categories the store is registered for (category_seller). */
    public function registeredCategoryOptions(int $sellerId): array;

    /** Whether the store's own categories link to, or its items use, this admin category. */
    public function categoryInUse(int $sellerId, int $categoryId): bool;
}
