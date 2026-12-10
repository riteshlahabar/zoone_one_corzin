<?php

declare(strict_types=1);

namespace Modules\Seller\Catalog\Livewire;

use App\Enums\ItemKind;

/** Services → Service categories → add / edit. All behaviour is in OwnCategoryForm. */
final class ServiceCategoryForm extends OwnCategoryForm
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
