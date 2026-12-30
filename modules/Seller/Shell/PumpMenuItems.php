<?php

declare(strict_types=1);

namespace Modules\Seller\Shell;

use App\Enums\BusinessType;
use App\Models\Seller;
use App\Support\SellerItemKinds;

/** The sidebar's Petrol Pump group, only for a Petrol Pump store. */
final class PumpMenuItems
{
    /** @return list<array<string, mixed>> */
    public function for(Seller $seller): array
    {
        if (SellerItemKinds::type($seller) !== BusinessType::PetrolPump) {
            return [];
        }

        return [[
            'label' => 'Petrol Pump',
            'icon' => 'package',
            'active' => ['seller.pump.*', 'seller.enquiry.*'],
            'children' => [
                ['label' => 'Fuel prices', 'route' => 'seller.pump.fuels', 'active' => ['seller.pump.fuels', 'seller.pump.fuels.*']],
                ['label' => 'EV chargers', 'route' => 'seller.pump.chargers', 'active' => ['seller.pump.chargers', 'seller.pump.chargers.*']],
                ['label' => 'Facilities', 'route' => 'seller.pump.facilities', 'active' => ['seller.pump.facilities', 'seller.pump.facilities.*']],
                ['label' => 'Photos', 'route' => 'seller.pump.photos', 'active' => ['seller.pump.photos', 'seller.pump.photos.*']],
                ['label' => 'Enquiries', 'route' => 'seller.enquiry.index', 'active' => 'seller.enquiry.*'],
            ],
        ]];
    }
}
