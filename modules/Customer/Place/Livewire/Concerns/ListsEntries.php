<?php

declare(strict_types=1);

namespace Modules\Customer\Place\Livewire\Concerns;

use App\Models\Category;
use App\Places\NearbyEntry;
use App\Places\NearbyListing;
use App\Places\NearbyPage;
use App\Repositories\Contracts\NearbyPlaceRepositoryContract;
use App\Support\CustomerLocation;
use App\Support\MapPoint;
use Modules\Customer\Place\Support\NearbyNote;
use Modules\Customer\Place\Support\PlacePins;

/**
 * The All and category tabs of `/places`: the admin's places and the
 * approved stores, near the customer when they chose a location (NearbyListing).
 * The map shows other pages' pins too, up to PlacePins' limit.
 */
trait ListsEntries
{
    /** @return array{found: NearbyPage<NearbyEntry>, pins: list<array<string, mixed>>, unmet: ?string} */
    private function entryData(?Category $category, ?MapPoint $gps): array
    {
        $search = mb_substr($this->search, 0, 80);
        $found = app(NearbyListing::class)->look(
            app(CustomerLocation::class)->pincode(), self::PER_PAGE, $this->getPage(), $category?->id, $this->radius(), $search, $this->openNow, $gps,
        );

        return [
            'found' => $found,
            'pins' => PlacePins::forEntries($found->onMap),
            'unmet' => NearbyNote::unmet(trim($search) !== '', $this->openNow),
        ];
    }

    /** A refused value stays in the property, so it is checked here too. */
    private function radius(): int
    {
        return in_array($this->withinKm, NearbyPlaceRepositoryContract::RADII_KM, true) ? $this->withinKm : NearbyListing::DEFAULT_KM;
    }
}
