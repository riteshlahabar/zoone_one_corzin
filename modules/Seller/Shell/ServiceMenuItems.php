<?php

declare(strict_types=1);

namespace Modules\Seller\Shell;

use App\Enums\ItemKind;
use App\Models\Seller;
use App\Repositories\Contracts\BookingRepositoryContract;
use App\Support\SellerItemKinds;

/**
 * The sidebar's Bookings and Services groups, only for a store that sells
 * services: everything a booking needs, then the services themselves. Decided
 * by the marketplace category's business type, never by its slug.
 */
final class ServiceMenuItems
{
    public function __construct(private readonly BookingRepositoryContract $bookings) {}

    /** @return list<array<string, mixed>> */
    public function for(Seller $seller): array
    {
        if (! SellerItemKinds::allows($seller, ItemKind::Service)) {
            return [];
        }

        $waiting = $this->bookings->sellerCounts((int) $seller->id)['incoming'] ?? 0;
        $badge = $waiting > 0 ? (string) $waiting : null;

        return [[
            'label' => 'Bookings',
            'icon' => 'calendar',
            'active' => ['seller.booking.*', 'seller.enquiry.*'],
            'badge' => $badge,
            'badgeColour' => 'danger',
            'children' => [
                [
                    'label' => 'Bookings',
                    'route' => 'seller.booking.index',
                    'active' => ['seller.booking.index', 'seller.booking.show'],
                    'badge' => $badge,
                    'badgeColour' => 'danger',
                ],
                ['label' => 'Time slots', 'route' => 'seller.booking.slots', 'active' => 'seller.booking.slots'],
                ['label' => 'Enquiries', 'route' => 'seller.enquiry.index', 'active' => 'seller.enquiry.*'],
                ['label' => 'Booking rules', 'route' => 'seller.booking.rules', 'active' => 'seller.booking.rules'],
            ],
        ], [
            'label' => 'Services',
            'icon' => 'package',
            'active' => 'seller.service.*',
            'children' => [
                ['label' => 'All services', 'route' => 'seller.service.index', 'active' => ['seller.service.index', 'seller.service.edit']],
                ['label' => 'Add service', 'route' => 'seller.service.create', 'active' => 'seller.service.create'],
            ],
        ]];
    }
}
