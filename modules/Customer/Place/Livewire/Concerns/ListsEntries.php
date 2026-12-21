<?php

declare(strict_types=1);

namespace Modules\Customer\Place\Livewire\Concerns;

use App\Models\Category;
use App\Places\NearbyEntry;
use App\Places\NearbyListing;
use App\Places\NearbyPage;
use App\Repositories\Contracts\NearbyPlaceRepositoryContract;
use App\Support\CustomerLocation;
use Modules\Customer\Place\Support\PlacePins;

/**
 * The All and category tabs of `/places`: the admin's places and the
 * approved stores, near the chosen pincode when there is one (NearbyListing).
 * The map shows other pages' pins too, up to PlacePins' limit.
 */
trait ListsEntries
{
    /** @return array{found: NearbyPage<NearbyEntry>, pins: list<array<string, mixed>>, filtered: bool} */
    private function entryData(?Category $category): array
    {
        $search = mb_substr($this->search, 0, 80);
        $found = app(NearbyListing::class)->look(
            app(CustomerLocation::class)->pincode(), self::PER_PAGE, $this->getPage(), $category?->id, $this->radius(), $search, $this->openNow,
        );

        return [
            'found' => $found,
            'pins' => PlacePins::forEntries($found->onMap),
            'filtered' => $this->openNow || trim($search) !== '',
        ];
    }

    /** A refused value stays in the property, so it is checked here too. */
    private function radius(): int
    {
        return in_array($this->withinKm, NearbyPlaceRepositoryContract::RADII_KM, true) ? $this->withinKm : NearbyListing::DEFAULT_KM;
    }
}
