<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Models\Category;
use App\Models\Item;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Public reads for the services vertical. A service is a published `items`
 * row of kind service in a category under the Services or Both
 * super-category; its packages are child rows of kind service. Nothing here branches on a slug.
 *
 * Every method is guest-safe: it returns only what a visitor may see — a
 * published service with at least one bookable package, from an approved store.
 */
interface ServiceRepositoryContract
{
    /** Active root categories under every active service super-category. */
    public function serviceCategories(): Collection;

    /** An active service category by slug, or null. */
    public function findServiceCategory(string $slug): ?Category;

    /**
     * Approved providers with at least one bookable service, each row carrying
     * `from_price_paise` (cheapest bookable package) and `rating_average`.
     *
     * @param  array{category_ids?: list<int>, min_rating?: float, today?: bool, store_ids?: list<int>, min_price_paise?: int, max_price_paise?: int, search?: string}  $filters
     * @param  string  $sort  recommended | rating | price_asc | price_desc
     */
    public function providerDirectoryQuery(array $filters = [], string $sort = 'recommended'): Builder;

    /** Every service findPublicService() would open, for a listing to narrow and paginate. */
    public function publicServicesQuery(): Builder;

    /** A bookable service with its bookable packages, gallery, store and category. */
    public function findPublicService(int $id): ?Item;

    /** One bookable package of one bookable service — the IDOR-safe pair. */
    public function findBookablePackage(int $serviceId, int $packageId): ?Item;

    /** Other bookable services in the same category, cheapest package first. */
    public function relatedServices(Item $service, int $limit = 3): Collection;

    /** @return Collection<int, Item> the shop's other bookable services, by name, with their bookable packages */
    public function othersOfShop(Item $service): Collection;

    /**
     * The shop's bookable services among these ids, with their bookable
     * packages; an id of another shop or of anything else is left out.
     *
     * @param  list<int>  $ids
     * @return Collection<int, Item> by id
     */
    public function findInShop(int $sellerId, array $ids): Collection;

    /**
     * The bookable services of each store, by name, with only the columns a
     * provider card reads: name, photo and price. One query for all stores.
     *
     * @param  list<int>  $sellerIds
     * @param  list<int>  $categoryIds  empty for every category
     * @return array<int, list<Item>> keyed by seller id
     */
    public function servicesForSellers(array $sellerIds, array $categoryIds = []): array;

    /**
     * Which of these ids findPublicService() would open, for a page of cards.
     *
     * @param  list<int>  $ids
     * @return list<int>
     */
    public function bookableAmong(array $ids): array;

    /** The booking-form dropdowns for a category, in order. */
    public function questionsForCategory(int $categoryId): Collection;

    /** @return Collection<int, Item> the store's own top-level items (any status) with every package */
    public function ownedServices(int $sellerId): Collection;

    /** The store's bookable package that takes longest, with its service as parent. */
    public function longestPackage(int $sellerId): ?Item;

    /** One of the store's own top-level items, or null — the seller-side IDOR guard. */
    public function findOwnedService(int $id, int $sellerId): ?Item;
}
