<?php

declare(strict_types=1);

namespace Modules\Seller\Shell;

use App\Enums\ItemKind;
use App\Models\Seller;
use App\Support\SellerItemKinds;

/**
 * The sidebar's Catalog group: products only. Services live in their own
 * group (ServiceMenuItems), so a Services store gets no Catalog group. A food
 * store's reads Food Menu (StoreWords), and a Both store's list is renamed
 * "All products".
 */
final class CatalogMenuItems
{
    /** @return list<array<string, mixed>> */
    public function for(Seller $seller): array
    {
        if (! SellerItemKinds::allows($seller, ItemKind::Product)) {
            return [];
        }

        $words = StoreWords::for($seller);

        return [[
            'label' => $words->catalogGroup,
            'icon' => 'package',
            'active' => ['seller.item.*'],
            'children' => [
                ['label' => SellerItemKinds::chooses($seller) ? 'All products' : $words->allItems, 'route' => 'seller.item.index', 'active' => ['seller.item.index', 'seller.item.edit']],
                ['label' => $words->addItem, 'route' => 'seller.item.create', 'active' => 'seller.item.create'],
                ['label' => $words->board, 'route' => 'seller.item.stock', 'active' => 'seller.item.stock'],
            ],
        ]];
    }
}
