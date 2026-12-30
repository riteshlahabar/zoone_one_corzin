<?php

declare(strict_types=1);

namespace App\Support;

use App\Enums\BusinessType;
use App\Enums\ItemKind;
use App\Models\Seller;

/**
 * What a store may list, from the business type of its marketplace category
 * (decision #49): Product and Food add items, Service adds services, and the
 * others add neither: a lodge's rooms, a pump's fuels and a trader's products
 * are not items. A store
 * whose category has no type yet (none picked, or left untyped by the
 * migration) keeps listing products, as it did before.
 */
final class SellerItemKinds
{
    /** The store's business type; Product for a store (or category) that has none yet. */
    public static function type(?Seller $seller): BusinessType
    {
        return $seller?->loadMissing('category.parent')->businessType() ?? BusinessType::Product;
    }

    /** @return list<ItemKind> empty for a lodge, a petrol pump and a market yard trader */
    public static function for(Seller $seller): array
    {
        return array_values(array_filter([self::type($seller)->itemKind()]));
    }

    public static function allows(Seller $seller, ItemKind $kind): bool
    {
        return in_array($kind, self::for($seller), true);
    }

    /** Whether the store picks between products and services (from several business types, with stores). */
    public static function chooses(Seller $seller): bool
    {
        return count(self::for($seller)) > 1;
    }
}
