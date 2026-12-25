<?php

declare(strict_types=1);

namespace Modules\Seller\Shell;

use App\Enums\BusinessType;
use App\Models\Seller;
use App\Repositories\Contracts\LodgingBookingRepositoryContract;
use App\Support\SellerItemKinds;

/** The sidebar's Lodging group, only for a Lodging store. The badge counts requests waiting for an answer. */
final class LodgingMenuItems
{
    public function __construct(private readonly LodgingBookingRepositoryContract $bookings) {}

    /** @return list<array<string, mixed>> */
    public function for(Seller $seller): array
    {
        if (SellerItemKinds::type($seller) !== BusinessType::Lodging) {
            return [];
        }

        $waiting = $this->bookings->waitingCount((int) $seller->id);
        $badge = $waiting > 0 ? (string) $waiting : null;

        return [[
            'label' => 'Lodging',
            'icon' => 'calendar',
            'active' => 'seller.lodging.*',
            'badge' => $badge,
            'badgeColour' => 'danger',
            'children' => [
                [
                    'label' => 'Bookings',
                    'route' => 'seller.lodging.index',
                    'active' => ['seller.lodging.index', 'seller.lodging.show'],
                    'badge' => $badge,
                    'badgeColour' => 'danger',
                ],
                ['label' => 'Room view', 'route' => 'seller.lodging.view', 'active' => 'seller.lodging.view'],
                ['label' => 'Room types', 'route' => 'seller.lodging.types', 'active' => ['seller.lodging.types', 'seller.lodging.types.*']],
                ['label' => 'Settings', 'route' => 'seller.lodging.settings', 'active' => 'seller.lodging.settings'],
            ],
        ]];
    }
}
