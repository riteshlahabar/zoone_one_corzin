<?php

declare(strict_types=1);

namespace Modules\Seller\Shell;

use App\Enums\BusinessType;
use App\Models\Seller;
use App\Support\SellerItemKinds;
use Illuminate\Support\Str;

/**
 * What the seller panel calls things for each business type. The defaults are
 * a product store's words; a food or service store names only its differences.
 * The sidebar, the dashboard and the screens read this instead of testing the
 * type themselves, so a menu label and its screen's title cannot disagree.
 */
final readonly class StoreWords
{
    private function __construct(
        // Where the store sells. Named by the business type: admin reads it too.
        public string $areas,
        public string $catalogGroup = 'Catalog',
        public string $allItems = 'All items',
        public string $addItem = 'Add item',
        public string $editItem = 'Edit item',
        public string $board = 'Stock & price',
        public string $listTitle = 'My catalog',
        public string $noun = 'item',
        // What the item form and its approval notes call one.
        public string $product = 'product',
        public string $inCatalog = 'in your catalog',
        public string $available = 'in stock',
        public string $unavailable = 'out of stock',
        public string $availableAgain = 'back in stock',
        // Food has no stock count (decisions #51, #58).
        public bool $countsStock = true,
        public string $emptyList = 'Your catalog is empty. Add an item, or import a file.',
        public string $emptyBoard = 'Nothing on sale yet. Add an item and it appears here once ZooneOne approves it.',
        public string $zone = 'Delivery zone',
        public string $orders = 'orders',
    ) {}

    /** The noun in the plural: items, dishes, services. */
    public function nouns(): string
    {
        return Str::plural($this->noun);
    }

    public static function for(?Seller $seller): self
    {
        $type = SellerItemKinds::type($seller);

        return match ($type) {
            BusinessType::Product => new self(areas: $type->areasLabel()),
            BusinessType::Food => new self(
                areas: $type->areasLabel(),
                catalogGroup: 'Food Menu',
                allItems: 'All dishes',
                addItem: 'Add dish',
                editItem: 'Edit dish',
                board: 'Price & availability',
                listTitle: 'All dishes',
                noun: 'dish',
                product: 'dish',
                inCatalog: 'on your menu',
                available: 'available',
                unavailable: 'not available',
                availableAgain: 'available again',
                countsStock: false,
                emptyList: 'Your food menu is empty. Add a dish, or import a file.',
                emptyBoard: 'Nothing on sale yet. Add a dish and it appears here once ZooneOne approves it.',
            ),
            BusinessType::Service => new self(
                areas: $type->areasLabel(),
                addItem: 'Add service',
                noun: 'service',
                zone: 'Shop location',
                orders: 'bookings',
            ),
        };
    }
}
