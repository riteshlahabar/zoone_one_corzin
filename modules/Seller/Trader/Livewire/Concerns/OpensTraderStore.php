<?php

declare(strict_types=1);

namespace Modules\Seller\Trader\Livewire\Concerns;

use App\Enums\BusinessType;
use App\Models\Seller;
use App\Support\SellerItemKinds;
use App\Trader\TraderOwner;
use Modules\Seller\Shell\CurrentStore;

/**
 * The store the trader screens work on: the open one, and only when it is a
 * Market Yard store. Every query and action asks here, so another store gets a
 * 404 on each of them, not only in the menu.
 */
trait OpensTraderStore
{
    private function store(): Seller
    {
        $store = app(CurrentStore::class)->withVertical();
        abort_if($store === null || SellerItemKinds::type($store) !== BusinessType::MarketYard, 404);

        return $store;
    }

    private function owner(): TraderOwner
    {
        return TraderOwner::store((int) $this->store()->id);
    }
}
