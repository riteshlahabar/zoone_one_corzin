<?php

declare(strict_types=1);

namespace Modules\Customer\Home\Livewire\Concerns;

use App\Enums\BusinessType;
use App\Enums\ItemKind;
use App\Repositories\Contracts\CatalogRepositoryContract;
use App\Repositories\Contracts\PopularItemRepositoryContract;
use App\Repositories\Contracts\ReviewSettingRepositoryContract;
use App\Repositories\Contracts\SellerRepositoryContract;
use App\Repositories\Contracts\TopRatedStoreRepositoryContract;
use App\Support\CategoryImageUrl;
use App\Support\ItemPhotoUrl;
use App\Support\PriceTag;
use Illuminate\Support\Str;

/**
 * Turns the three collections the storefront reads into flat card arrays, so
 * the Blade partials render strings and never reach into a model.
 *
 * Two things live here rather than in a view. Money is formatted once, through
 * App\Support\Money, because a rupee figure must never be built in Blade. And
 * `items.image_path` is seller-supplied free text with no upload pipeline
 * behind it, so it is only used when it is an https URL or a site-relative
 * path — otherwise the card shows one neutral placeholder graphic. Stores
 * have no image column, so their cards always use it.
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
            $isService = $vertical->type === BusinessType::Service;

            foreach ($vertical->rootCategories as $category) {
                if (count($tiles) >= $limit) {
                    return $tiles;
                }

                $tiles[] = [
                    'name' => (string) $category->name,
                    'label' => Str::upper((string) $vertical->name),
                    'photo' => CategoryImageUrl::smallOrPlaceholder($category->image_path),
                    'url' => $isService
                        ? route('customer.services.category', ['category' => $category->slug])
                        : route('customer.catalog', ['category' => $category->slug]),
                ];
            }
        }

        return $tiles;
    }

    /**
     * The service categories admin created under the live Services verticals,
     * each opening its provider list. Empty when no service vertical exists.
     *
     * @return list<array{name: string, label: string, photo: string, url: string}>
     */
    private function serviceTiles(int $limit): array
    {
        $tiles = [];

        foreach (app(CatalogRepositoryContract::class)->publicDirectory() as $vertical) {
            if ($vertical->type !== BusinessType::Service) {
                continue;
            }

            foreach ($vertical->rootCategories as $category) {
                if (count($tiles) >= $limit) {
                    return $tiles;
                }

                $tiles[] = [
                    'name' => (string) $category->name,
                    'label' => Str::upper((string) $vertical->name),
                    'photo' => CategoryImageUrl::smallOrPlaceholder($category->image_path),
                    'url' => route('customer.services.category', ['category' => $category->slug]),
                ];
            }
        }

        return $tiles;
    }

    /**
     * @return list<array{
     *     id: int, name: string, service: bool, store: string, category: string,
     *     price: string, photo: string, url: string
     * }>
     */
    private function productCards(int $limit, ?string $servesPincode): array
    {
        $cards = [];

        $items = app(PopularItemRepositoryContract::class)
            ->popularPubliclyListed($limit, $servesPincode)
            ->values();

        foreach ($items as $item) {
            $cards[] = [
                'id' => (int) $item->id,
                'name' => (string) $item->name,
                // A service is booked, not saved: its card gets no wishlist heart.
                'service' => $item->kind === ItemKind::Service,
                'store' => (string) ($item->seller?->store_name ?? ''),
                'category' => (string) ($item->category?->name ?? ''),
                'price' => $item->listingPriceLabel(),
                'tag' => PriceTag::for($item),
                'food' => $item->foodType()->value,
                'photo' => self::photo($item->image_path),
                'url' => $item->publicUrl(),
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
     *     photo: string, url: string, directionsUrl: string, rating: ?string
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

        foreach ($stores->values() as $store) {
            $cards[] = [
                'name' => (string) $store->store_name,
                'vertical' => (string) ($store->category?->name ?? ''),
                'city' => (string) $store->city,
                'isOpen' => $store->isOpenNow(),
                'photo' => $store->smallCoverUrl() ?? self::placeholder(),
                'url' => route('customer.store', ['id' => (int) $store->id]),
                'directionsUrl' => $store->directionsUrl(),
                'rating' => $topRated
                    ? number_format((float) $store->reviews_avg, 1).' ('.(int) $store->reviews_total.' '.Str::plural('review', (int) $store->reviews_total).')'
                    : null,
            ];
        }

        return ['topRated' => $topRated, 'cards' => $cards];
    }

    private static function photo(?string $stored): string
    {
        $stored = trim((string) $stored);

        if (ItemPhotoUrl::isStored($stored)) {
            return (string) ItemPhotoUrl::small($stored);
        }

        return $stored !== '' && Str::startsWith($stored, ['https://', '/'])
            ? $stored
            : self::placeholder();
    }

    /** The one neutral image used wherever no real image exists. */
    private static function placeholder(): string
    {
        return asset('assets/customer/placeholder.svg');
    }
}
