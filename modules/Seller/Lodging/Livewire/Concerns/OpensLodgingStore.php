<?php

declare(strict_types=1);

namespace Modules\Seller\Lodging\Livewire\Concerns;

use App\Enums\BusinessType;
use App\Support\SellerItemKinds;
use Modules\Seller\Shell\CurrentStore;

/**
 * The store the lodging screens work on: the open one, and only when it is a
 * Lodging store. Every query and action asks here, so a store that is not a
 * lodge gets a 404 on each of them, not only in the menu.
 */
trait OpensLodgingStore
{
    private function storeId(): int
    {
        $store = app(CurrentStore::class)->withVertical();
        abort_if($store === null || SellerItemKinds::type($store) !== BusinessType::Lodging, 404);

        return (int) $store->id;
    }
}
