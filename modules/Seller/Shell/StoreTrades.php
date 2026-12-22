<?php

declare(strict_types=1);

namespace Modules\Seller\Shell;

use App\Enums\BusinessType;
use App\Enums\ItemKind;
use App\Models\Seller;
use App\Repositories\Contracts\OrderRepositoryContract;
use App\Support\SellerItemKinds;

/**
 * Whether the open store takes orders, bookings or both, from its business
 * type. A service store takes bookings; it still reaches its orders while it
 * has any from before. The sidebar and the money screens ask this one class,
 * so a menu entry and the screen behind it cannot disagree.
 */
final class StoreTrades
{
    public function __construct(private readonly OrderRepositoryContract $orders) {}

    public function takesOrders(Seller $seller): bool
    {
        return SellerItemKinds::allows($seller, ItemKind::Product)
            || $this->orders->existsForSeller((int) $seller->getKey());
    }

    public function takesBookings(Seller $seller): bool
    {
        return SellerItemKinds::type($seller) === BusinessType::Service;
    }
}
