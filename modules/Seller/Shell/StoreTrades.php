<?php

declare(strict_types=1);

namespace Modules\Seller\Shell;

use App\Enums\ItemKind;
use App\Models\Seller;
use App\Repositories\Contracts\OrderRepositoryContract;
use App\Support\SellerItemKinds;

/**
 * Whether the open store takes orders, bookings or both, from its business
 * type. A service or lodging store takes bookings, a petrol pump or a market
 * yard trader only enquiries; each still reaches its orders while it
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
        return SellerItemKinds::type($seller)->takesBookings();
    }

    /** Whether money comes in here: Earnings and Wallet are for a store with orders or bookings. */
    public function earns(Seller $seller): bool
    {
        return $this->takesBookings($seller) || $this->takesOrders($seller);
    }
}
