<?php

declare(strict_types=1);

namespace Modules\Customer\Home\Livewire\Concerns;

use App\Enums\SuperCategoryType;
use App\Repositories\Contracts\CatalogRepositoryContract;
use App\Repositories\Contracts\ItemRepositoryContract;
use App\Repositories\Contracts\ReviewSettingRepositoryContract;
use App\Repositories\Contracts\SellerRepositoryContract;
use App\Repositories\Contracts\TopRatedStoreRepositoryContract;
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
     * The categories admin created (Grocery, Cleaning…) under the live
     * super-categories, in admin's own order: super-category first, then
     * category. A Services category opens its provider list; any other
     * opens the item listing.
     *
     * @return list<array{name: string, label: string, photo: string, url: string}>
     */
    private function categoryTiles(int $limit): array
    {
        $tiles = [];

        foreach (app(CatalogRepositoryContract::class)->publicDirectory() as $vertical) {
            $isService = $vertical->type === SuperCategoryType::Service;

            foreach ($vertical->rootCategories as $category) {
                if (count($tiles) >= $limit) {
                    return $tiles;
                }

                $tiles[] = [
                    'name' => (string) $category->name,
                    'label' => Str::upper((string) $vertical->name),
                    'photo' => Str::startsWith((string) $category->image_path, ['http://', 'https://'])
                        ? (string) $category->image_path
                        : self::placeholder(self::CATEGORY_PHOTOS, count($tiles)),
                    'url' => $isService
                        ? route('customer.services.category', ['category' => $category->slug])
                        : route('customer.catalog', ['category' => $category->slug]),
                ];
            }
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
                'food' => $item->foodType()->value,
                'photo' => self::photo($item->image_path, self::PRODUCT_PHOTOS, $index),
                'url' => route('customer.item', ['id' => (int) $item->id]),
            ];
        }

        return $cards;
    }

    /**
     * Top-rated stores (published average ≥ the admin's minimum over at least
     * the admin's minimum count of reviews, decided 09-12-2026). When no store
     * qualifies yet the strip falls back to the plain store list, and says so
     * by its heading — it never claims a rating a store does not have.
     *
     * @return array{topRated: bool, cards: list<array{
     *     name: string, vertical: string, city: string, isOpen: bool,
     *     photo: string, url: string, rating: ?string
     * }>}
     */
    private function storeCards(?string $servesPincode): array
    {
        $settings = app(ReviewSettingRepositoryContract::class)->current();

        $stores = app(TopRatedStoreRepositoryContract::class)->topRated(
            (int) $settings->home_store_limit,
            $settings->homeMinAverage(),
            (int) $settings->home_min_reviews,
            $servesPincode,
        );
        $topRated = $stores->isNotEmpty();

        if (! $topRated) {
            $stores = app(SellerRepositoryContract::class)
                ->publiclyListedStores((int) $settings->home_store_limit, $servesPincode);
        }

        $cards = [];

        foreach ($stores->values() as $index => $store) {
            $cards[] = [
                'name' => (string) $store->store_name,
                'vertical' => (string) ($store->superCategory?->name ?? ''),
                'city' => (string) $store->city,
                'isOpen' => $store->isOpenNow(),
                'photo' => self::placeholder(self::STORE_PHOTOS, $index),
                'url' => route('customer.store', ['id' => (int) $store->id]),
                'rating' => $topRated
                    ? number_format((float) $store->reviews_avg, 1).' ('.(int) $store->reviews_total.' reviews)'
                    : null,
            ];
        }

        return ['topRated' => $topRated, 'cards' => $cards];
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
