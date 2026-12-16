<?php

declare(strict_types=1);

namespace App\Repositories\Concerns;

use App\Models\Item;
use App\Repositories\Contracts\ServingStoreRepositoryContract;
use App\Support\Pincode;
use Illuminate\Database\Eloquent\Builder;

/**
 * Who may see an item, and whether its store reaches the visitor. Shared by
 * the listings and the storefront search, so neither can drift from the other.
 *
 * @property-read ServingStoreRepositoryContract $servingStores
 */
trait ListsPublicItems
{
    /**
     * The one definition of "a customer may see this": the item is on sale and
     * its store is approved. Written once so no storefront query can forget
     * half of it.
     */
    private function publiclyListed(): Builder
    {
        return $this->ofTradingStores(Item::query()->sellable());
    }

    /** The store's half of it, whatever the items are. */
    private function ofTradingStores(Builder $items): Builder
    {
        return $items
            // Loaded for the "From ₹X" price on cards and the option picker.
            ->with('variants')
            ->whereHas('seller', function (Builder $seller): void {
                $seller->trading();
            });
    }

    /**
     * Narrow a public query to stores that reach one pincode.
     *
     * A no-op when no pincode is set, which is the whole point: a visitor who
     * has not chosen a location still sees the catalog. An unknown pincode is
     * the serving-store repository's business, not this one's — it falls back
     * to an exact store-pincode match, so the two screens never disagree.
     */
    private function servedBy(Builder $query, ?string $servesPincode): void
    {
        if (! Pincode::isValid((string) $servesPincode)) {
            return;
        }

        $query->whereIn('seller_id', $this->servingStores->idsServingPincode((string) $servesPincode));
    }
}
