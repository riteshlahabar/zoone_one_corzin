<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\Item;
use App\Models\Seller;

/**
 * Which GST rate applies to an item sold by a store: the product's own rate,
 * else its parent's (a variant), else its category default, else 0. A store
 * with no GSTIN is not GST-registered and charges none.
 */
final class GstRateResolver
{
    public function bpsFor(Item $item, Seller $seller): int
    {
        if (trim((string) $seller->gstin) === '') {
            return 0;
        }

        $item->loadMissing(['gstRate', 'parent.gstRate', 'category.defaultGstRate', 'category.parent.defaultGstRate']);

        // The subcategory's default, else its marketplace category's.
        $rate = $item->gstRate
            ?? $item->parent?->gstRate
            ?? $item->category?->defaultGstRate
            ?? $item->category?->parent?->defaultGstRate;

        return (int) ($rate?->rate_bps ?? 0);
    }
}
