<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Models\Coupon;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Builder;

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
     * @param  array{search?: string, super_category_id?: int, deal?: string}  $filters
     * @param  list<int>|null  $sellerIds
     */
    public function liveOffersQuery(array $filters, string $sort, ?array $sellerIds, DateTimeInterface $now): Builder;

    /** One live offer the customer may see, or null (the caller 404s). */
    public function findLiveOffer(int $id, ?array $sellerIds, DateTimeInterface $now): ?Coupon;
}
