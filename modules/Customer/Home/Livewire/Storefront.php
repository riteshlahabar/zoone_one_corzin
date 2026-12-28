<?php

declare(strict_types=1);

namespace Modules\Customer\Home\Livewire;

use App\Models\Category;
use App\Places\NearbyListing;
use App\Support\CustomerLocation;
use Illuminate\Contracts\View\View;
use Illuminate\Database\QueryException;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Modules\Customer\Home\Livewire\Concerns\BuildsStorefrontCards;
use Modules\Customer\Place\Livewire\NearbyPlaces;
use Modules\Customer\Place\Support\NearbyNote;
use Modules\Customer\Place\Support\PlacePins;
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

    /** Rows beside the nearby map; more would run past it. */
    private const NEARBY_ROWS = 5;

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
            'nearbyMap' => $this->nearbyMap(),
        ]);
    }

    /**
     * The nearby map: the admin's places and approved stores of the All tab of
     * `/places`, by the same rule: around the customer (their GPS position, else
     * the pincode's centre), else the nearest further away, or all of them
     * without a location. Display only — no listing filters on it, and the GPS
     * position is not among what it returns. The rows beside it are the
     * categories `/places` has a tab for.
     *
     * @return array{categories: iterable<Category>, pins: list<array<string, mixed>>, centre: ?array{lat: float, lng: float}, label: ?string, around: ?string, note: ?string}
     */
    private function nearbyMap(): array
    {
        $location = app(CustomerLocation::class);
        $gps = $location->gps();

        try {
            $found = app(NearbyListing::class)->look($location->pincode(), NearbyPlaces::PER_PAGE, gps: $gps);
            $categories = app(NearbyListing::class)->categories()->take(self::NEARBY_ROWS);
        } catch (QueryException $e) {
            // The places table is not migrated yet: the rest of the home page still works.
            report($e);
            $found = null;
            $categories = [];
        }

        return [
            'categories' => $categories,
            'pins' => PlacePins::forEntries($found?->onMap ?? []),
            'centre' => PlacePins::centre($location->point()),
            'label' => $location->label(),
            'around' => $gps === null ? $location->label() : 'your current location',
            'note' => $found === null ? null : NearbyNote::for($found, $location->pincode(), NearbyListing::DEFAULT_KM, fromGps: $gps !== null),
        ];
    }
}
