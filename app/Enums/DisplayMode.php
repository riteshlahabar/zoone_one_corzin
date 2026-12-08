<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * How a super-category's storefront is laid out. Chosen per vertical by admin,
 * so a new vertical never needs a code change to get a listing screen.
 */
enum DisplayMode: string
{
    use HasOptions;

    /** Browse shops first, then their menu. Food, water. */
    case SellerFirst = 'seller-first';

    /** Browse products across all sellers. General products, stationery. */
    case ItemFirst = 'item-first';

    /** Search box leads; browsing is secondary. Medicine. */
    case SearchFirst = 'search-first';

    /** A flat priced list with no imagery. Refills, bulk SKUs. */
    case SkuList = 'sku-list';

    /** Pick a provider, then book a time slot. Services. */
    case Service = 'service';

    public function label(): string
    {
        return match ($this) {
            self::SellerFirst => 'Seller first',
            self::ItemFirst => 'Item first',
            self::SearchFirst => 'Search first',
            self::SkuList => 'SKU list',
            self::Service => 'Service',
        };
    }

    public function hint(): string
    {
        return match ($this) {
            self::SellerFirst => 'Customer picks a shop, then browses its items.',
            self::ItemFirst => 'Customer browses items across every seller.',
            self::SearchFirst => 'Search leads; used where the catalog is huge.',
            self::SkuList => 'Flat priced list, no images.',
            self::Service => 'Customer picks a provider, then books a time slot.',
        };
    }
}
