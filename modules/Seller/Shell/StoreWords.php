<?php

declare(strict_types=1);

namespace Modules\Seller\Shell;

use App\Enums\BusinessType;
use App\Models\Seller;
use App\Support\SellerItemKinds;
use Illuminate\Support\Str;

/**
 * What the seller panel calls things for each business type. The defaults are
 * a product store's words; any other store names only its differences.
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
        public string $orders = 'orders',
        // The Photo tips box above each photo upload: rules, then example pictures
        // (file in public/assets/images/photo-tips, right or wrong, caption).
        /** @var list<string> */
        public array $photoTips = [
            'First photo shows the front of the product',
            'Plain light background',
            'No text, logo, watermark or price on the photo',
            'Good light, sharp, not blurry',
            'Show every side in the other photos',
        ],
        /** @var list<array{0: string, 1: bool, 2: string}> */
        public array $photoExamples = [
            ['product-good.svg', true, 'Plain background'],
            ['product-busy.svg', false, 'Busy background'],
            ['product-text.svg', false, 'Text or price on it'],
            ['product-blurry.svg', false, 'Blurry'],
        ],
    ) {}

    /** The noun in the plural: items, dishes, services, rooms, details, products. */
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
                photoTips: [
                    'First photo shows the dish on its plate, from above or at a slight angle',
                    'Your real dish, not a photo from the internet',
                    'Good light, sharp, not blurry',
                    'No text, logo, watermark or price on the photo',
                ],
                photoExamples: [
                    ['food-good.svg', true, 'Plate from above'],
                    ['food-text.svg', false, 'Text or price on it'],
                    ['food-blurry.svg', false, 'Blurry'],
                    ['food-dark.svg', false, 'Too dark'],
                ],
            ),
            BusinessType::Service => new self(
                areas: $type->areasLabel(),
                addItem: 'Add service',
                noun: 'service',
                orders: 'bookings',
                photoTips: [
                    'Real photos of your work or your shop',
                    'No stock photos or photos from the internet',
                    'No text, logo, watermark or price on the photo',
                    'Good light, sharp, not blurry',
                ],
                photoExamples: [
                    ['service-good.svg', true, 'Your real shop or work'],
                    ['service-stock.svg', false, 'Stock or internet photo'],
                    ['service-text.svg', false, 'Text or price on it'],
                    ['service-blurry.svg', false, 'Blurry'],
                ],
            ),
            BusinessType::Lodging => new self(
                areas: $type->areasLabel(),
                addItem: 'Add room',
                noun: 'room',
                product: 'room',
                countsStock: false,
                orders: 'bookings',
                photoTips: [
                    'First photo shows the bed and the whole room',
                    'Your real room, not a photo from the internet',
                    'Clean room, lights on, not blurry',
                    'Show the bathroom and the view in the other photos',
                    'No text, logo, watermark or price on the photo',
                ],
                photoExamples: [
                    ['room-good.svg', true, 'Whole room, good light'],
                    ['room-text.svg', false, 'Text or price on it'],
                    ['room-blurry.svg', false, 'Blurry'],
                    ['room-dark.svg', false, 'Too dark'],
                ],
            ),
            // What a pump lists is its fuel prices, EV chargers and facilities.
            BusinessType::PetrolPump => new self(
                areas: $type->areasLabel(),
                addItem: 'Add fuel price',
                noun: 'detail',
                countsStock: false,
                orders: 'enquiries',
            ),
            BusinessType::MarketYard => new self(
                areas: $type->areasLabel(),
                addItem: 'Add product',
                noun: 'product',
                countsStock: false,
                orders: 'enquiries',
            ),
        };
    }
}
