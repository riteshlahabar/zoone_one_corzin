<?php

declare(strict_types=1);

namespace App\Support;

use App\Enums\ItemKind;
use App\Models\Seller;

/**
 * What a store may list, from the business type of its marketplace category
 * (decision #49): Product and Food add items, Service adds services. A store
 * whose category has no type yet (none picked, or left untyped by the
 * migration) keeps listing products, as it did before.
 */
final class SellerItemKinds
{
    /** @return list<ItemKind> */
    public static function for(Seller $seller): array
    {
        $type = $seller->loadMissing('category.parent')->businessType();

        return [$type?->itemKind() ?? ItemKind::Product];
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
