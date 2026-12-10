<?php

declare(strict_types=1);

namespace Modules\Seller\Catalog\Livewire;

use App\Enums\ItemKind;

/** Services → Service categories. All behaviour is in OwnCategoryTable. */
final class ServiceCategoryList extends OwnCategoryTable
{
    protected function kind(): ItemKind
    {
        return ItemKind::Service;
    }

    protected function routeStem(): string
    {
        return 'service-category';
    }

    protected function menuGroup(): string
    {
        return 'Services';
    }
}
