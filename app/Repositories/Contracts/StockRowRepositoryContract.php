<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Models\Item;
use Illuminate\Database\Eloquent\Builder;

/**
 * The rows that carry a product's stock count: a product's own row (not a
 * Variable product's, which only its variations sell through) and each of its
 * variations. Every lookup is scoped to one store.
 */
interface StockRowRepositoryContract
{
    /** A row of this store, with its product, held for update until the transaction ends. */
    public function lock(int $id, int $sellerId): ?Item;

    /** The id of the row of this store with this SKU, case ignored; null when it has none. */
    public function idBySku(string $sku, int $sellerId): ?int;

    /**
     * The stock rows of the given products, each product's rows together:
     * its own row first, then its variations, cheapest first.
     *
     * @param  Builder<Item>  $products  Already scoped to the store and filtered.
     * @return Builder<Item>
     */
    public function ofProducts(int $sellerId, Builder $products): Builder;
}
