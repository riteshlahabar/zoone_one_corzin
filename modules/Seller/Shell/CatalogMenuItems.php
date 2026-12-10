<?php

declare(strict_types=1);

namespace Modules\Seller\Shell;

use App\Enums\ItemKind;
use App\Models\Seller;
use App\Support\SellerItemKinds;

/**
 * The sidebar's Catalog group: products only. Services live in their own
 * group (ServiceMenuItems), so a Services store gets no Catalog group, a
 * Both store's list is renamed "All products", and a Product store's group
 * is unchanged.
 */
final class CatalogMenuItems
{
    /** @return list<array<string, mixed>> */
    public function for(Seller $seller): array
    {
        if (! SellerItemKinds::allows($seller, ItemKind::Product)) {
            return [];
        }

        $both = SellerItemKinds::chooses($seller);

        return [[
            'label' => 'Catalog',
            'icon' => 'package',
            'active' => ['seller.item.*', 'seller.product-category.*'],
            'children' => [
                ['label' => $both ? 'All products' : 'All items', 'route' => 'seller.item.index', 'active' => ['seller.item.index', 'seller.item.edit']],
                ['label' => 'Product categories', 'route' => 'seller.product-category.index', 'active' => 'seller.product-category.*'],
                ['label' => 'Add item', 'route' => 'seller.item.create', 'active' => 'seller.item.create'],
                ['label' => 'Stock & price', 'route' => 'seller.item.stock', 'active' => 'seller.item.stock'],
            ],
        ]];
    }
}
