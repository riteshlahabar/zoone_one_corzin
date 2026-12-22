<?php

declare(strict_types=1);

namespace Modules\Seller\TableBooking\Livewire\Concerns;

use App\Enums\BusinessType;
use App\Support\SellerItemKinds;
use Modules\Seller\Shell\CurrentStore;

/**
 * The store the table booking screens work on: the open one, and only when it
 * is a Food store. Every query and action asks here, so a store that is not a
 * restaurant gets a 404 on each of them, not only in the menu.
 */
trait OpensFoodStore
{
    private function storeId(): int
    {
        $store = app(CurrentStore::class)->withVertical();
        abort_if($store === null || SellerItemKinds::type($store) !== BusinessType::Food, 404);

        return (int) $store->id;
    }
}
