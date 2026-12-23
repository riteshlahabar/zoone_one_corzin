<?php

declare(strict_types=1);

namespace App\Pricing;

use App\Models\Item;
use App\Models\Seller;
use App\Pricing\Data\CommissionRate;
use App\Repositories\Contracts\SellerRepositoryContract;
use App\Support\GstRateResolver;

/**
 * Which commission a store's item is charged at, found the way checkout and
 * booking find it (point 78): the store's own slab, else the slab of the
 * item's marketplace category, else the business type's or the platform's
 * default; a Subscription-only store pays none. The GST rate comes from
 * GstRateResolver, as on the order line.
 *
 * The item may be one being typed in and not saved yet: only its
 * category_id, gst_rate_id and parent_item_id are read.
 */
final class ItemCommissionRate
{
    public function __construct(
        private readonly SellerRepositoryContract $sellers,
        private readonly GstRateResolver $gstRates,
    ) {}

    public function for(Seller $seller, Item $item): CommissionRate
    {
        $category = $item->loadMissing('category')->category;
        $marketplaceId = $category === null ? null : (int) ($category->parent_id ?? $category->id);

        return new CommissionRate(
            $this->sellers->commissionWithSource($seller, $marketplaceId)['slab'],
            $this->gstRates->bpsFor($item, $seller),
        );
    }
}
