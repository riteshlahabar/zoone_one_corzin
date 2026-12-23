<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Models\Item;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * The rows that carry a product's stock count: a product's own row (not a
 * Variable product's, which only its variations sell through) and each of its
 * variations. Every lookup is scoped to one store.
 */
interface StockRowRepositoryContract
{
    /** A row of this store, with its product, held for update until the transaction ends. */
    public function lock(int $id, int $sellerId): ?Item;

    /**
     * The rows of this store with this SKU, case ignored. A SKU is unique in a
     * store by rule, not by index, so more than one is possible on old rows.
     *
     * @return Collection<int, Item>
     */
    public function withSku(string $sku, int $sellerId): Collection;

    /**
     * The stock rows of this store with this name and no SKU: a product and
     * its variations share one name.
     *
     * @return Collection<int, Item>
     */
    public function withoutSku(string $name, int $sellerId): Collection;

    /**
     * The stock rows of the given products, each product's rows together:
     * its own row first, then its variations, cheapest first.
     *
     * @param  Builder<Item>  $products  Already scoped to the store and filtered.
     * @return Builder<Item>
     */
    public function ofProducts(int $sellerId, Builder $products): Builder;
}
