<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\Item;
use App\Models\Seller;

/**
 * Which GST rate applies to an item sold by a store: the product's own rate,
 * else its parent's (a variant), else its marketplace category's default, else
 * 0. A store with no GSTIN is not GST-registered and charges none.
 *
 * GST is set on marketplace categories only. A rate saved on a subcategory
 * before that is no longer shown to the admin, so it never overrides the
 * marketplace category; it counts only while that category has no rate, so
 * tax already being charged does not drop to 0.
 */
final class GstRateResolver
{
    public function bpsFor(Item $item, Seller $seller): int
    {
        if (trim((string) $seller->gstin) === '') {
            return 0;
        }

        $item->loadMissing(['gstRate', 'parent.gstRate', 'category.defaultGstRate', 'category.parent.defaultGstRate']);

        // An item may sit directly in a marketplace category: it has no parent, so its own default is read.
        $rate = $item->gstRate
            ?? $item->parent?->gstRate
            ?? $item->category?->parent?->defaultGstRate
            ?? $item->category?->defaultGstRate;

        return (int) ($rate?->rate_bps ?? 0);
    }
}
