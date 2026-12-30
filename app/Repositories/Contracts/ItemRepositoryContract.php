<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Enums\ItemStatus;
use App\Models\Item;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * Catalog item queries. Actions and Livewire screens depend on this interface,
 * never on the concrete repository.
 */
interface ItemRepositoryContract
{
    /**
     * The sort keys the public listing understands, and the only ones it will
     * act on. The vocabulary lives with the query that implements it so a
     * screen validates against the same list the repository matches against.
     *
     * @var list<string>
     */
    public const PUBLIC_SORTS = ['recommended', 'price-asc', 'price-desc', 'newest', 'name'];

    /** Query for a list screen to sort, filter and paginate. */
    public function query(): Builder;

    /**
     * The seller panel's list query, narrowed to one store before a screen ever
     * sees it. A seller list built on query() would show every store's catalog.
     */
    public function queryForSeller(int $sellerId): Builder;

    public function find(int $id): ?Item;

    /**
     * The only way a public storefront screen may load an item from a URL id.
     *
     * `/i/{id}` is an enumerable public identifier, so the filter is part of
     * the query rather than the screen: the row must be published, in stock,
     * not withdrawn by admin, and owned by an approved store. Anything else
     * comes back null so the screen can 404 instead of leaking a draft, a
     * rejected item or a suspended store's catalog.
     */
    public function findPubliclyListed(int $id): ?Item;

    /**
     * The same gate without the stock or the shop's pause: a sold-out or
     * paused listing still has its page, so a saved link says it cannot be
     * bought instead of "not found". Never for a list or a basket.
     */
    public function findForItemPage(int $id): ?Item;

    /**
     * More of the same store's publicly listed catalog in one category, for
     * the "you may also like" strip. Same filter as findPubliclyListed(), so
     * the strip cannot surface a row the detail screen would have 404'd.
     *
     * @return Collection<int, Item>
     */
    public function relatedPubliclyListed(Item $item, int $limit = 4, ?string $servesPincode = null): Collection;

    /**
     * The `/c/{category}` listing query: publicly listed rows inside one
     * category branch, narrowed by the filters the screen collected and
     * ordered by one of PUBLIC_SORTS.
     *
     * The filter lives here rather than on the screen for the same reason
     * findPubliclyListed()'s does — a listing that forgot half of it would
     * publish drafts and suspended stores. Prices are paise, never floats,
     * and `$sort` is matched against PUBLIC_SORTS instead of being treated as
     * a column name. The screen paginates the builder server-side.
     *
     * `$servesPincode` is the customer's chosen location: the rows are
     * narrowed to stores whose declared delivery zone reaches it, so a
     * listing cannot offer an item checkout would refuse to deliver. Null
     * leaves it unfiltered — a visitor who has not chosen a location yet
     * still sees the shelf, because an empty storefront is a worse answer
     * than an unfiltered one.
     *
     * `$search` matches the item name or its seller tags (bound LIKE).
     *
     * @param  list<int>  $categoryIds  the category and its descendants
     */
    public function publicListingQuery(
        array $categoryIds,
        ?int $minPaise = null,
        ?int $maxPaise = null,
        string $sort = 'recommended',
        ?string $servesPincode = null,
        ?string $search = null,
    ): Builder;

    /**
     * The newest publicly listed products across every approved store: what
     * the storefront's "popular products" strip (PopularItemRepositoryContract)
     * fills up with. Same filter as findPubliclyListed(), so the strip can
     * never surface a row the detail screen would have 404'd.
     *
     * `$servesPincode` narrows it to stores that reach the customer's chosen
     * location, the same way publicListingQuery() does. Null does not filter.
     *
     * @return Collection<int, Item>
     */
    public function latestPubliclyListed(int $limit, ?string $servesPincode = null): Collection;

    /**
     * One store's publicly listed shelf, as a query the store profile paginates
     * server-side. Same "a customer may see this" filter as
     * findPubliclyListed(), narrowed to one seller.
     *
     * `$search` keeps the items whose name has every word of it, as the search
     * boxes of the other listings do. Blank text narrows nothing.
     */
    public function publicShelfForSeller(int $sellerId, string $search = ''): Builder;

    /** The only way a seller screen may load an item: scoped to its own store. */
    public function findForSeller(int $id, int $sellerId): ?Item;

    /** Item with everything the moderation screen shows, in one trip. */
    public function findForAdmin(int $id): ?Item;

    /** Scoped to the store: a slug is unique within one seller's catalog only. */
    /** Whether another product or variation of this store already uses the SKU (point 18, decision 9). */
    public function skuTaken(string $sku, int $sellerId, ?int $ignoreId = null): bool;

    public function slugExists(string $slug, int $sellerId, ?int $ignoreId = null): bool;

    /**
     * One store's products and services with this name, sizes and packages left
     * out, so a re-import updates its item. A store may use a name twice.
     *
     * @return Collection<int, Item>
     */
    public function namedInStore(int $sellerId, string $name): Collection;

    /** @return array<string, int> status value => count, for the list filter badges */
    public function countsByStatus(): array;

    /** One store's rows that are actually on sale right now — its dashboard tile. */
    public function sellableCountForSeller(int $sellerId): int;

    /** One store's whole catalog, however each row stands. */
    public function countForSeller(int $sellerId): int;

    /**
     * One store's counted items at or below $threshold units, emptiest first —
     * the dashboard's low-stock card. Uncounted rows (null stock_qty) never list.
     *
     * @return Collection<int, Item>
     */
    public function lowStockForSeller(int $sellerId, int $threshold, int $limit): Collection;

    public function countWithStatus(ItemStatus $status): int;

    /**
     * The items a bulk action may touch, scoped to the ids the screen selected.
     *
     * @param  list<int>  $ids
     * @return Collection<int, Item>
     */
    public function findMany(array $ids): Collection;

    /**
     * The same ids, narrowed to one store. Bulk ids arrive from the browser, so
     * a seller screen must intersect them with its own catalog before acting —
     * findMany() alone would let a tampered checkbox reprice a rival's items.
     *
     * @param  list<int>  $ids
     * @return list<int> only the ids that really belong to this store
     */
    public function idsOwnedBySeller(array $ids, int $sellerId): array;
}
