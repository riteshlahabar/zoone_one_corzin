<?php

declare(strict_types=1);

namespace Modules\Customer\Place\Livewire\Concerns;

use App\Models\Category;
use App\Places\NearbyEntry;
use App\Places\NearbyListing;
use App\Repositories\Contracts\NearbyPlaceRepositoryContract;
use App\Support\CustomerLocation;
use Illuminate\Pagination\LengthAwarePaginator;
use Modules\Customer\Place\Support\PlacePins;

/**
 * The All and category tabs of `/places`: the admin's places and the
 * approved stores near the chosen pincode. Every pin of the result is on the
 * map; the cards are paged.
 */
trait ListsEntries
{
    /** @return array{entries: LengthAwarePaginator<int, NearbyEntry>, pins: list<array<string, mixed>>, centre: ?array{lat: float, lng: float}, measured: bool} */
    private function entryData(?Category $category): array
    {
        $location = app(CustomerLocation::class);
        $found = app(NearbyListing::class)->near($location->pincode(), $category?->id, $this->radius(), mb_substr($this->search, 0, 80), $this->openNow);
        $point = $location->point();
        $page = min(max(1, $this->getPage()), max(1, (int) ceil($found->count() / self::PER_PAGE)));

        return [
            'entries' => new LengthAwarePaginator($found->forPage($page, self::PER_PAGE)->values(), $found->count(), self::PER_PAGE, $page),
            'pins' => PlacePins::forEntries($found),
            'centre' => PlacePins::centre($point),
            'measured' => $point !== null,
        ];
    }

    /** A refused value stays in the property, so it is checked here too. */
    private function radius(): int
    {
        return in_array($this->withinKm, NearbyPlaceRepositoryContract::RADII_KM, true) ? $this->withinKm : NearbyListing::DEFAULT_KM;
    }
}
