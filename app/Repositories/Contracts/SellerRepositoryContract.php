<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Enums\SellerStatus;
use App\Models\CommissionSlab;
use App\Models\Seller;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

interface SellerRepositoryContract
{
    /** Query for the admin seller list to sort, filter and paginate. */
    public function query(): Builder;

    public function find(int $id): ?Seller;

    /** Seller with everything the KYC viewer shows, in one trip. */
    public function findForReview(int $id): ?Seller;

    /**
     * A handful of stores a guest may be shown, for the storefront's "popular
     * local stores" strip. Only an approved store is publicly listed, so the
     * status clause lives here and not on the screen. Nothing from KYC,
     * commission or payout is loaded — a customer never sees those.
     *
     * `$servesPincode` narrows the strip to stores that reach the customer's
     * chosen location. Null leaves it unfiltered, which is what a visitor who
     * has not chosen one yet must still see.
     *
     * @return Collection<int, Seller>
     */
    public function publiclyListedStores(int $limit, ?string $servesPincode = null): Collection;

    /**
     * The store directory's query, for server-side pagination. APPROVED only,
     * with a sort key the repository whitelists — the screen never names a
     * column. KYC, commission and payout columns are not even selected.
     *
     * `serves_pincode` filters to stores whose declared delivery zone covers
     * that pincode's centroid — the storefront's location filter. An unknown
     * pincode falls back to an exact pincode match, and an absent one filters
     * nothing: an unfiltered list is a better answer than an empty one.
     *
     * @param  array{search?: ?string, business_type?: ?string, fulfilment?: ?string, open_now?: bool, serves_pincode?: ?string}  $filters
     */
    public function publiclyListedQuery(array $filters = [], string $sort = 'name'): Builder;

    /**
     * One store for `/stores/{id}`. An unapproved id resolves to null so the
     * screen can abort(404) rather than leak a record that is not trading.
     */
    public function findPubliclyListed(int $id): ?Seller;

    /** @return array<string, string> sort key => label, for the directory's sort box. */
    public function publicSortOptions(): array;

    public function slugExists(string $slug, ?int $ignoreId = null): bool;

    /** @return array<int, string> id => store name, for a store select box or filter. */
    public function sellerOptions(): array;

    /** @return array<string, int> status value => count, for list filter badges */
    public function countsByStatus(): array;

    public function pendingKycCount(): int;

    public function countWithStatus(SellerStatus $status): int;

    /**
     * Every per-seller override, newest first. The shared slab is never listed
     * here — an override is always its own row.
     *
     * @return Collection<int, CommissionSlab>
     */
    public function commissionOverrides(Seller $seller): Collection;

    /** The slab a new order would snapshot today: the override if one is live, else the business type's default. */
    public function effectiveCommissionSlab(Seller $seller, ?int $categoryId = null): ?CommissionSlab;

    /** @return array{slab: ?CommissionSlab, source: string} The rate and where it came from (point 77). */
    public function commissionWithSource(Seller $seller, ?int $categoryId = null): array;

    /** @return list<array{category: string, slab: ?CommissionSlab, source: string, label: string}> */
    public function commissionByCategory(Seller $seller): array;

    /**
     * The most recently registered stores, any status, for the admin dashboard.
     *
     * @return Collection<int, Seller>
     */
    public function latestRegistered(int $limit = 5): Collection;
}
