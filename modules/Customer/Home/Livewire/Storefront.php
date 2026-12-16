<?php

declare(strict_types=1);

namespace Modules\Customer\Home\Livewire;

use App\Support\CustomerLocation;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Modules\Customer\Home\Livewire\Concerns\BuildsStorefrontCards;
use Modules\Customer\Shell\Concerns\ReadsCustomerLocation;

/**
 * The storefront landing page at `/`.
 *
 * Public by design: a guest must reach it, so there is no gate and no record
 * lookup — the screen takes no id, no slug and no query string, which is why
 * it has no IDOR surface to scope. Every data strip comes from repositories
 * that filter on publicly-listed status themselves (CatalogRepository's active
 * verticals, ItemRepository's published-and-in-stock items of approved stores,
 * SellerRepository's approved stores), so this class never writes a where
 * clause of its own.
 *
 * Content comes from the canonical design page's `<main id="home">`. The
 * design's demo-only sections (offers, testimonials) had no data behind them
 * and were removed; every remaining strip renders real rows or an empty state.
 */
#[Layout('customer::layouts.app')]
#[Title('ZOONE ONE — Discover Offers. Shop Smart.')]
final class Storefront extends Component
{
    use BuildsStorefrontCards;
    use ReadsCustomerLocation;

    /** The carousel scrolls, so a full vertical list is fine; the cap is a sanity bound. */
    private const CATEGORY_TILES = 12;

    /** One row of four, as the design has it. */
    private const PRODUCT_CARDS = 4;

    /** One row of three service categories, as the design has it. */
    private const SERVICE_TILES = 3;

    public function render(): View
    {
        // Read once and passed down, never re-read per strip: the repositories
        // resolve the centroid themselves, and this screen must not carry a
        // coordinate. See docs/status/parallel/names.md.
        $pincode = $this->locationPincode();
        $stores = $this->storeCards($pincode);

        return view('customer::home.storefront', [
            'categoryTiles' => $this->categoryTiles(self::CATEGORY_TILES),
            'serviceTiles' => $this->serviceTiles(self::SERVICE_TILES),
            'productCards' => $this->productCards(self::PRODUCT_CARDS, $pincode),
            'storeCards' => $stores['cards'],
            'storesTopRated' => $stores['topRated'],
            'locationLabel' => $pincode,
            'nearbyPoint' => $this->nearbyPoint(),
        ]);
    }

    /**
     * Where the nearby map centres: the chosen pincode's centroid, null when
     * it has none. Display only — no listing filters on it, so the no-coordinate rule above holds.
     *
     * A pincode without coordinates is named in words instead.
     *
     * @return array{near: string, label: string}|null
     */
    private function nearbyPoint(): ?array
    {
        $location = app(CustomerLocation::class);
        $centroid = $location->centroid();

        return $centroid === null ? null : [
            'near' => $centroid->lat === null || $centroid->lng === null
                ? (string) $location->area()
                : round((float) $centroid->lat, 5).','.round((float) $centroid->lng, 5),
            'label' => $centroid->label(),
        ];
    }
}
