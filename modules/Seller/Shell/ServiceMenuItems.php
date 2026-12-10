<?php

declare(strict_types=1);

namespace Modules\Seller\Shell;

use App\Enums\ItemKind;
use App\Models\Seller;
use App\Repositories\Contracts\BookingRepositoryContract;
use App\Support\SellerItemKinds;

/**
 * The sidebar's Services group, for a Services or Both store only: the
 * store's services, adding one, and everything a booking needs. Decided by
 * the super-category's type, never by its slug. The booking routes keep
 * their seller.booking.* / seller.enquiry.* names; only the group moved.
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
            'label' => 'Services',
            'icon' => 'calendar',
            'active' => ['seller.service.*', 'seller.service-category.*', 'seller.booking.*', 'seller.enquiry.*'],
            'badge' => $badge,
            'badgeColour' => 'danger',
            'children' => [
                ['label' => 'All services', 'route' => 'seller.service.index', 'active' => ['seller.service.index', 'seller.service.edit']],
                ['label' => 'Service categories', 'route' => 'seller.service-category.index', 'active' => 'seller.service-category.*'],
                ['label' => 'Add service', 'route' => 'seller.service.create', 'active' => 'seller.service.create'],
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
        ]];
    }
}
