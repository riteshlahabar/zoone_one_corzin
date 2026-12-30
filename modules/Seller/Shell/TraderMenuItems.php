<?php

declare(strict_types=1);

namespace Modules\Seller\Shell;

use App\Enums\BusinessType;
use App\Models\Seller;
use App\Support\SellerItemKinds;

/** The sidebar's Trader group, only for a Market Yard store. */
final class TraderMenuItems
{
    /** @return list<array<string, mixed>> */
    public function for(Seller $seller): array
    {
        if (SellerItemKinds::type($seller) !== BusinessType::MarketYard) {
            return [];
        }

        return [[
            'label' => 'Trader',
            'icon' => 'package',
            'active' => ['seller.trader.*', 'seller.enquiry.*'],
            'children' => [
                ['label' => 'Trader details', 'route' => 'seller.trader.details', 'active' => 'seller.trader.details'],
                ['label' => 'All products', 'route' => 'seller.trader.products', 'active' => ['seller.trader.products', 'seller.trader.products.edit']],
                ['label' => 'Add product', 'route' => 'seller.trader.products.create', 'active' => 'seller.trader.products.create'],
                ['label' => 'Enquiries', 'route' => 'seller.enquiry.index', 'active' => 'seller.enquiry.*'],
            ],
        ]];
    }
}
