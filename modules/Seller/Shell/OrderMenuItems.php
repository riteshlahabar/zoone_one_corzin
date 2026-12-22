<?php

declare(strict_types=1);

namespace Modules\Seller\Shell;

use App\Models\Seller;
use App\Repositories\Contracts\OrderRepositoryContract;
use Illuminate\Support\Facades\Route;

/**
 * The sidebar's Orders group. A service store takes bookings instead, so it
 * gets this group only while it still has orders from before.
 */
final class OrderMenuItems
{
    public function __construct(
        private readonly OrderRepositoryContract $orders,
        private readonly StoreTrades $trades,
    ) {}

    /** @return list<array<string, mixed>> */
    public function for(Seller $seller): array
    {
        if (! $this->trades->takesOrders($seller)) {
            return [];
        }

        $waiting = $this->waitingBadge($seller);

        return [[
            'label' => 'Orders',
            'icon' => 'to-do',
            'active' => 'seller.order.*',
            // The one count worth interrupting a seller for: orders that
            // are waiting on their decision and nobody else's.
            'badge' => $waiting,
            'badgeColour' => 'danger',
            'children' => [
                [
                    'label' => 'Incoming',
                    'route' => 'seller.order.incoming',
                    'active' => 'seller.order.incoming',
                    'badge' => $waiting,
                    'badgeColour' => 'danger',
                ],
                ['label' => 'Active', 'route' => 'seller.order.active', 'active' => 'seller.order.active'],
                ['label' => 'Completed', 'route' => 'seller.order.completed', 'active' => 'seller.order.completed'],
                ['label' => 'Refund requests', 'route' => 'seller.order.refunds', 'active' => 'seller.order.refunds'],
            ],
        ]];
    }

    /**
     * Orders waiting on this store, or null when there are none — the sidebar
     * renders no badge for null, so "0" never sits there looking like an alert.
     *
     * Counted only once the queue screen exists: a badge pointing at an unbuilt
     * route would be a dead number. The seller id comes from the record the
     * panel already loaded, never a URL.
     */
    private function waitingBadge(Seller $seller): ?string
    {
        if (! Route::has('seller.order.incoming') || $seller->getKey() === null) {
            return null;
        }

        $waiting = $this->orders->awaitingSellerCount((int) $seller->getKey());

        return $waiting > 0 ? (string) $waiting : null;
    }
}
