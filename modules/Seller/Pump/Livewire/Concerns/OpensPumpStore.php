<?php

declare(strict_types=1);

namespace Modules\Seller\Pump\Livewire\Concerns;

use App\Enums\BusinessType;
use App\Pump\PumpOwner;
use App\Support\SellerItemKinds;
use Modules\Seller\Shell\CurrentStore;

/**
 * The store the petrol pump screens work on: the open one, and only when it is
 * a petrol pump. Every query and action asks here, so any other store gets a
 * 404 on each of them, not only in the menu.
 */
trait OpensPumpStore
{
    private function storeId(): int
    {
        $store = app(CurrentStore::class)->withVertical();
        abort_if($store === null || SellerItemKinds::type($store) !== BusinessType::PetrolPump, 404);

        return (int) $store->id;
    }

    private function owner(): PumpOwner
    {
        return PumpOwner::store($this->storeId());
    }
}
