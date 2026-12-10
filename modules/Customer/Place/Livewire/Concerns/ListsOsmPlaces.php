<?php

declare(strict_types=1);

namespace Modules\Customer\Place\Livewire\Concerns;

use App\Places\Contracts\NearbyPlacesSource;
use App\Places\OsmPlace;
use App\Places\PlacesUnavailable;
use App\Places\PlaceType;
use App\Support\CustomerLocation;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * The OpenStreetMap half of `/places`: public places around the customer's
 * pincode centroid (the same point the home "nearby" map uses — GPS is
 * matched to a pincode by the header picker, so there is one location).
 *
 * The source does the lookup, caching and per-visitor limit; this only
 * filters the answer by name and "open now" and pages it. A failed lookup
 * is a message on the page, never an exception.
 */
trait ListsOsmPlaces
{
    /** @return array{osmPlaces: ?LengthAwarePaginator, osmError: ?string, point: ?array{lat: float, lng: float, label: string}} */
    protected function osmData(?PlaceType $type, int $perPage): array
    {
        $centroid = app(CustomerLocation::class)->centroid();

        if ($centroid === null) {
            return ['osmPlaces' => null, 'osmError' => null, 'point' => null];
        }

        $point = ['lat' => (float) $centroid->lat, 'lng' => (float) $centroid->lng, 'label' => $centroid->label()];

        try {
            $places = app(NearbyPlacesSource::class)
                ->near($type, $point['lat'], $point['lng'], $this->withinKm, (string) request()->ip());
        } catch (PlacesUnavailable $e) {
            return ['osmPlaces' => null, 'osmError' => $e->userMessage(), 'point' => $point];
        }

        $needle = mb_strtolower(trim($this->search));
        $places = $places
            ->when($needle !== '', fn ($c) => $c->filter(fn (OsmPlace $p): bool => str_contains(mb_strtolower($p->name), $needle)))
            ->when($this->openNow, fn ($c) => $c->filter(fn (OsmPlace $p): bool => $p->isOpenNow() === true))
            ->values();

        $page = max(1, min($this->getPage(), (int) ceil(max(1, $places->count()) / $perPage)));

        return [
            'osmPlaces' => new LengthAwarePaginator($places->forPage($page, $perPage)->values(), $places->count(), $perPage, $page),
            'osmError' => null,
            'point' => $point,
        ];
    }
}
