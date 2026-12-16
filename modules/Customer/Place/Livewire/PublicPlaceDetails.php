<?php

declare(strict_types=1);

namespace Modules\Customer\Place\Livewire;

use App\Places\Contracts\NearbyPlacesSource;
use App\Places\PlacesUnavailable;
use App\Serviceability\Haversine;
use App\Support\CustomerLocation;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * `/places/public/{placeId}` — one public place from Google.
 *
 * Public data, so no owner to scope to. The route restricts the id's
 * characters and the source checks them again; an unknown id, or a place that
 * is not one of our types, is a 404. When the lookup cannot be made the page
 * offers the place on Google Maps, never an exception page.
 */
#[Layout('customer::layouts.app')]
final class PublicPlaceDetails extends Component
{
    #[Locked]
    public string $placeId = '';

    public function mount(string $placeId): void
    {
        $this->placeId = $placeId;
    }

    public function render(): View
    {
        try {
            $place = app(NearbyPlacesSource::class)->find($this->placeId, (string) request()->ip());
        } catch (PlacesUnavailable $e) {
            return view('customer::place.public-details', ['place' => null, 'unavailable' => $e])
                ->title('Nearby Places | ZOONE ONE');
        }

        abort_if($place === null, 404);

        $centroid = app(CustomerLocation::class)->centroid();

        if ($centroid?->lat !== null && $centroid->lng !== null) {
            $place = $place->withDistance(Haversine::kilometres((float) $centroid->lat, (float) $centroid->lng, $place->lat, $place->lng));
        }

        return view('customer::place.public-details', ['place' => $place, 'unavailable' => null])
            ->title($place->name.' | Nearby Places | ZOONE ONE');
    }
}
