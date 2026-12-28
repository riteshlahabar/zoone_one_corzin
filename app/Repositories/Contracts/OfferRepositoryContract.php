<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Models\Coupon;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * The storefront's Offers & Deals: seller coupons a customer may see right
 * now. A coupon is shown only while it is live (active, not blocked, inside
 * its window, uses left) and its store trades (approved, KYC verified, plan
 * running). $sellerIds narrows to the stores covering the customer's pincode;
 * null means no location is chosen, so every trading store counts.
 */
interface OfferRepositoryContract
{
    /** Sort keys the Offers page offers, key => label. */
    public const SORTS = [
        'featured' => 'Featured',
        'discount' => 'Highest discount',
        'ending' => 'Ending soon',
    ];

    /** Quick filters, key => label. '' is "All deals". */
    public const DEALS = [
        '' => 'All deals',
        'under499' => 'Under ₹499',
        'half' => '50% off or more',
        'ending' => 'Ending soon',
    ];

    /** "Ending soon" means the coupon ends within this many days. */
    public const ENDING_SOON_DAYS = 3;

    /**
     * @param  array{search?: string, business_type?: string, deal?: string}  $filters
     * @param  list<int>|null  $sellerIds
     */
    public function liveOffersQuery(array $filters, string $sort, ?array $sellerIds, DateTimeInterface $now): Builder;

    /**
     * One live offer of a trading store, or null (the caller 404s). Not narrowed
     * by pincode: the store's own page shows the same offers to everyone.
     */
    public function findLiveOffer(int $id, DateTimeInterface $now): ?Coupon;

    /**
     * Every live offer of one store, best first. "Best" is the "Highest
     * discount" sort. The caller has already checked that the store trades.
     *
     * @return Collection<int, Coupon>
     */
    public function liveForStore(int $sellerId, DateTimeInterface $now): Collection;

    /**
     * The best live offer of each store, by the same rule, in one query.
     * A store without a live offer has no entry. The caller passes stores it
     * already lists, so they trade.
     *
     * @param  list<int>  $sellerIds
     * @return Collection<int, Coupon> seller id => coupon
     */
    public function bestForStores(array $sellerIds, DateTimeInterface $now): Collection;
}
