<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\Exceptions\DeleteBlockedException;
use App\Models\CatalogAttribute;

/** Deletes an attribute and its options, refused while any listing has a value for it. */
final class DeleteCatalogAttributeAction
{
    public function handle(CatalogAttribute $attribute): void
    {
        $listings = $attribute->values()->distinct()->count('item_id');
        if ($listings > 0) {
            throw DeleteBlockedException::because('attribute', ['listings using it' => $listings]);
        }

        $attribute->delete();
    }
}
