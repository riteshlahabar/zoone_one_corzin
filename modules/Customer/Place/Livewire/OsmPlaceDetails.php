<?php

declare(strict_types=1);

namespace Modules\Customer\Place\Livewire;

use App\Places\Contracts\NearbyPlacesSource;
use App\Places\OsmPlace;
use App\Places\PlacesUnavailable;
use App\Serviceability\Haversine;
use App\Support\CustomerLocation;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * `/places/osm/{osmType}/{osmId}` — one public place from OpenStreetMap.
 *
 * Public data, so no owner to scope to; the route already restricts
 * osmType to node|way|relation and osmId to digits, and mount() checks both
 * again. An element that is not one of our place types is a 404. A failed
 * lookup is a friendly message, never an exception page.
 */
#[Layout('customer::layouts.app')]
final class OsmPlaceDetails extends Component
{
    #[Locked]
    public string $osmType = '';

    #[Locked]
    public int $osmId = 0;

    public function mount(string $osmType, int $osmId): void
    {
        abort_unless(in_array($osmType, OsmPlace::OSM_TYPES, true) && $osmId > 0, 404);

        $this->osmType = $osmType;
        $this->osmId = $osmId;
    }

    public function render(): View
    {
        try {
            $place = app(NearbyPlacesSource::class)->find($this->osmType, $this->osmId, (string) request()->ip());
        } catch (PlacesUnavailable $e) {
            return view('customer::place.osm-details', ['place' => null, 'error' => $e->userMessage()])
                ->title('Nearby Places | ZOONE ONE');
        }

        abort_if($place === null, 404);

        $centroid = app(CustomerLocation::class)->centroid();

        if ($centroid !== null) {
            $place = $place->withDistance(Haversine::kilometres((float) $centroid->lat, (float) $centroid->lng, $place->lat, $place->lng));
        }

        return view('customer::place.osm-details', ['place' => $place, 'error' => null])
            ->title($place->name.' | Nearby Places | ZOONE ONE');
    }
}
