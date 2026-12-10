<?php

declare(strict_types=1);

namespace Modules\Seller\Shell;

use App\Enums\ItemKind;
use App\Models\Seller;
use App\Repositories\Contracts\BookingRepositoryContract;
use App\Support\SellerItemKinds;

/**
 * The sidebar's Bookings group, for a Services or Both store only. Decided
 * by the super-category's type, never by its slug. Split out of SellerMenu
 * to keep that file under the 300-line rule.
 */
final class BookingMenuItems
{
    public function __construct(private readonly BookingRepositoryContract $bookings) {}

    /** @return list<array<string, mixed>> */
    public function for(Seller $seller): array
    {
        if (! SellerItemKinds::allows($seller, ItemKind::Service)) {
            return [];
        }

        $waiting = $this->bookings->sellerCounts((int) $seller->id)['incoming'] ?? 0;

        return [[
            'label' => 'Bookings',
            'icon' => 'calendar',
            // Enquiries sit under Bookings, so their screens keep this open too.
            'active' => ['seller.booking.*', 'seller.enquiry.*'],
            'badge' => $waiting > 0 ? (string) $waiting : null,
            'badgeColour' => 'danger',
            'children' => [
                ['label' => 'All bookings', 'route' => 'seller.booking.index', 'active' => ['seller.booking.index', 'seller.booking.show']],
                ['label' => 'Weekly slots', 'route' => 'seller.booking.slots', 'active' => 'seller.booking.slots'],
                ['label' => 'Booking rules', 'route' => 'seller.booking.rules', 'active' => 'seller.booking.rules'],
                ['label' => 'Enquiries', 'route' => 'seller.enquiry.index', 'active' => 'seller.enquiry.*'],
            ],
        ]];
    }
}
