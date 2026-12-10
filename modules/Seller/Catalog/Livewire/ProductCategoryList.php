<?php

declare(strict_types=1);

namespace Modules\Seller\Catalog\Livewire;

use App\Enums\ItemKind;

/** Catalog → Product categories. All behaviour is in OwnCategoryTable. */
final class ProductCategoryList extends OwnCategoryTable
{
    protected function kind(): ItemKind
    {
        return ItemKind::Product;
    }

    protected function routeStem(): string
    {
        return 'product-category';
    }

    protected function menuGroup(): string
    {
        return 'Catalog';
    }
}
