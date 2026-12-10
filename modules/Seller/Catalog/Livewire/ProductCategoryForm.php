<?php

declare(strict_types=1);

namespace Modules\Seller\Catalog\Livewire;

use App\Enums\ItemKind;

/** Catalog → Product categories → add / edit. All behaviour is in OwnCategoryForm. */
final class ProductCategoryForm extends OwnCategoryForm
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
