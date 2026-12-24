<?php

declare(strict_types=1);

namespace Modules\Seller\Shell;

use App\Enums\BusinessType;
use App\Models\Seller;
use App\Repositories\Contracts\TableBookingRepositoryContract;
use App\Support\SellerItemKinds;

/** The sidebar's Table Bookings group, only for a Food store. The badge counts requests waiting for an answer. */
final class TableBookingMenuItems
{
    public function __construct(private readonly TableBookingRepositoryContract $bookings) {}

    /** @return list<array<string, mixed>> */
    public function for(Seller $seller): array
    {
        if (SellerItemKinds::type($seller) !== BusinessType::Food) {
            return [];
        }

        $waiting = $this->bookings->waitingCount((int) $seller->id);
        $badge = $waiting > 0 ? (string) $waiting : null;

        return [[
            'label' => 'Table Bookings',
            'icon' => 'calendar',
            'active' => 'seller.table-booking.*',
            'badge' => $badge,
            'badgeColour' => 'danger',
            'children' => [
                [
                    'label' => 'Bookings',
                    'route' => 'seller.table-booking.index',
                    'active' => ['seller.table-booking.index', 'seller.table-booking.show'],
                    'badge' => $badge,
                    'badgeColour' => 'danger',
                ],
                ['label' => 'Table view', 'route' => 'seller.table-booking.view', 'active' => 'seller.table-booking.view'],
                ['label' => 'Tables', 'route' => 'seller.table-booking.tables', 'active' => ['seller.table-booking.tables', 'seller.table-booking.tables.*']],
                ['label' => 'Timings & settings', 'route' => 'seller.table-booking.setup', 'active' => 'seller.table-booking.setup'],
            ],
        ]];
    }
}
