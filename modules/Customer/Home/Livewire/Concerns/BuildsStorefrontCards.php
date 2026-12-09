<?php

declare(strict_types=1);

namespace Modules\Customer\Home\Livewire\Concerns;

use App\Repositories\Contracts\CatalogRepositoryContract;
use App\Repositories\Contracts\ItemRepositoryContract;
use App\Repositories\Contracts\SellerRepositoryContract;
use Illuminate\Support\Str;

/**
 * Turns the three collections the storefront reads into flat card arrays, so
 * the Blade partials render strings and never reach into a model.
 *
 * Two things live here rather than in a view. Money is formatted once, through
 * App\Support\Money, because a rupee figure must never be built in Blade. And
 * `items.image_path` is seller-supplied free text with no upload pipeline
 * behind it, so it is only used when it is an https URL or a site-relative
 * path — otherwise the card falls back to the design's own Unsplash
 * placeholder. The placeholders stay placeholders: no media table, no asset
 * pipeline, exactly as the design package intends.
 *
 * Two of the three strips take the customer's chosen pincode and hand it
 * straight to the repository, so the home page shows only what reaches them.
 * The category tiles do not: a vertical is a taxonomy row, not a shop, and
 * hiding one because no nearby store stocks it would make the storefront look
 * broken rather than local.
 */
trait BuildsStorefrontCards
{
    /**
     * The twelve category photos from the design page, reused in order so a
     * vertical with no artwork still renders the designed tile.
     *
     * @var list<string>
     */
    private const CATEGORY_PHOTOS = [
        'https://images.unsplash.com/photo-1542838132-92c53300491e?auto=format&fit=crop&w=700&q=85',
        'https://images.unsplash.com/photo-1483985988355-763728e1935b?auto=format&fit=crop&w=700&q=85',
        'https://images.unsplash.com/photo-1498049794561-7780e7231661?auto=format&fit=crop&w=700&q=85',
        'https://images.unsplash.com/photo-1616486338812-3dadae4b4ace?auto=format&fit=crop&w=700&q=85',
        'https://images.unsplash.com/photo-1596462502278-27bfdc403348?auto=format&fit=crop&w=700&q=85',
        'https://images.unsplash.com/photo-1576091160399-112ba8d25d1d?auto=format&fit=crop&w=700&q=85',
        'https://images.unsplash.com/photo-1507842217343-583bb7270b66?auto=format&fit=crop&w=700&q=85',
        'https://images.unsplash.com/photo-1513201099705-a9746e1e201f?auto=format&fit=crop&w=700&q=85',
        'https://images.unsplash.com/photo-1486262715619-67b85e0b08d3?auto=format&fit=crop&w=700&q=85',
        'https://images.unsplash.com/photo-1517836357463-d25dfeac3438?auto=format&fit=crop&w=700&q=85',
        'https://images.unsplash.com/photo-1510017803434-a899398421b3?auto=format&fit=crop&w=700&q=85',
        'https://images.unsplash.com/photo-1450778869180-41d0601e046e?auto=format&fit=crop&w=700&q=85',
    ];

    /** @var list<string> */
    private const PRODUCT_PHOTOS = [
        'https://images.unsplash.com/photo-1505740420928-5e560c06d30e?auto=format&fit=crop&w=700&q=80',
        'https://images.unsplash.com/photo-1584917865442-de89df76afd3?auto=format&fit=crop&w=700&q=80',
        'https://images.unsplash.com/photo-1485955900006-10f4d324d411?auto=format&fit=crop&w=700&q=80',
        'https://images.unsplash.com/photo-1524805444758-089113d48a6d?auto=format&fit=crop&w=700&q=80',
    ];

    /** @var list<string> */
    private const STORE_PHOTOS = [
        'https://images.unsplash.com/photo-1542838132-92c53300491e?auto=format&fit=crop&w=700&q=85',
        'https://images.unsplash.com/photo-1560066984-138dadb4c035?auto=format&fit=crop&w=700&q=85',
        'https://images.unsplash.com/photo-1498049794561-7780e7231661?auto=format&fit=crop&w=700&q=85',
        'https://images.unsplash.com/photo-1616486338812-3dadae4b4ace?auto=format&fit=crop&w=700&q=85',
    ];

    /**
     * The verticals admin has switched on, in admin's own display order. Each
     * tile goes to the category directory rather than to /c/{category}: a
     * vertical is not a category slug, and guessing one would 404.
     *
     * @return list<array{name: string, photo: string, url: string}>
     */
    private function categoryTiles(int $limit): array
    {
        $url = route('customer.categories');
        $tiles = [];

        $verticals = app(CatalogRepositoryContract::class)
            ->activeSuperCategories()
            ->take($limit)
            ->values();

        foreach ($verticals as $index => $vertical) {
            $tiles[] = [
                'name' => (string) $vertical->name,
                'photo' => self::placeholder(self::CATEGORY_PHOTOS, $index),
                'url' => $url,
            ];
        }

        return $tiles;
    }

    /**
     * @return list<array{
     *     name: string, store: string, category: string,
     *     price: string, photo: string, url: string
     * }>
     */
    private function productCards(int $limit, ?string $servesPincode): array
    {
        $cards = [];

        $items = app(ItemRepositoryContract::class)
            ->latestPubliclyListed($limit, $servesPincode)
            ->values();

        foreach ($items as $index => $item) {
            $cards[] = [
                'name' => (string) $item->name,
                'store' => (string) ($item->seller?->store_name ?? ''),
                'category' => (string) ($item->category?->name ?? ''),
                'price' => $item->listingPriceLabel(),
                'photo' => self::photo($item->image_path, self::PRODUCT_PHOTOS, $index),
                'url' => route('customer.item', ['id' => (int) $item->id]),
            ];
        }

        return $cards;
    }

    /**
     * @return list<array{
     *     name: string, vertical: string, city: string,
     *     isOpen: bool, photo: string, url: string
     * }>
     */
    private function storeCards(int $limit, ?string $servesPincode): array
    {
        $cards = [];

        $stores = app(SellerRepositoryContract::class)
            ->publiclyListedStores($limit, $servesPincode)
            ->values();

        foreach ($stores as $index => $store) {
            $cards[] = [
                'name' => (string) $store->store_name,
                'vertical' => (string) ($store->superCategory?->name ?? ''),
                'city' => (string) $store->city,
                'isOpen' => $store->isOpenNow(),
                'photo' => self::placeholder(self::STORE_PHOTOS, $index),
                'url' => route('customer.store', ['id' => (int) $store->id]),
            ];
        }

        return $cards;
    }

    /** @param  list<string>  $pool */
    private static function photo(?string $stored, array $pool, int $index): string
    {
        $stored = trim((string) $stored);

        return $stored !== '' && Str::startsWith($stored, ['https://', '/'])
            ? $stored
            : self::placeholder($pool, $index);
    }

    /** @param  list<string>  $pool */
    private static function placeholder(array $pool, int $index): string
    {
        return $pool[$index % count($pool)];
    }
}
