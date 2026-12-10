<?php

declare(strict_types=1);

namespace App\Actions\Catalog\Concerns;

use App\Models\Item;

/**
 * A product's variants and a service's package tiers carry their parent's
 * status — the same rule the item form and SaveServicePackageAction keep —
 * so a publish or unpublish from the list moves the whole family at once.
 * Only status is copied: stock, prices and names are left untouched.
 */
trait CarriesStatusToChildren
{
    private function carryStatusToChildren(Item $parent): void
    {
        $parent->variants()->get()->each(
            fn (Item $child) => $child->forceFill(['status' => $parent->status->value])->save(),
        );
    }
}
