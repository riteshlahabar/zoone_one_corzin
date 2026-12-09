<?php

declare(strict_types=1);

namespace App\Support;

use App\Enums\ItemKind;
use App\Models\Seller;

/**
 * Which item kinds a store may list, read off its super-category's type:
 * a Product store lists products, a Services store services, a Both store
 * either. A store whose super-category carries no type is treated as a
 * product store, the column's default.
 */
final class SellerItemKinds
{
    /** @return list<ItemKind> */
    public static function for(Seller $seller): array
    {
        $type = $seller->superCategory?->type;

        if ($type === null) {
            return [ItemKind::Product];
        }

        $preset = $type->presetKind();

        return $preset !== null ? [$preset] : [ItemKind::Product, ItemKind::Service];
    }

    public static function allows(Seller $seller, ItemKind $kind): bool
    {
        return in_array($kind, self::for($seller), true);
    }

    /** Whether the store chooses per item (a Both store) rather than being preset. */
    public static function chooses(Seller $seller): bool
    {
        return count(self::for($seller)) > 1;
    }
}
