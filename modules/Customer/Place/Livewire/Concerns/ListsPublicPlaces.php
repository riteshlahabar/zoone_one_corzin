<?php

declare(strict_types=1);

namespace Modules\Customer\Place\Livewire\Concerns;

use App\Places\Contracts\NearbyPlacesSource;
use App\Places\PlacesUnavailable;
use App\Places\PlaceType;
use App\Places\PublicPlace;
use App\Support\CustomerLocation;
use Illuminate\Support\Collection;

/**
 * The public-places half of `/places`: what is around the customer's pincode
 * centroid (the same point the home "nearby" map uses — GPS is matched to a
 * pincode by the header picker, so there is one location).
 *
 * Google Maps searches get that place in words, so they also work for a
 * pincode without coordinates; only the list itself needs the point.
 *
 * Every call here is a paid, uncached lookup, so this runs once per render and
 * the page avoids needless renders: the whole (capped) list is shown at once
 * and the name search filters it in the browser. A failed lookup becomes
 * Google Maps links on the page, never an exception.
 */
trait ListsPublicPlaces
{
    /** @return array{publicPlaces: ?Collection<int, PublicPlace>, unavailable: ?PlacesUnavailable, point: ?array{area: string, label: string}} */
    protected function publicData(?PlaceType $type): array
    {
        $location = app(CustomerLocation::class);
        $area = $location->area();

        if ($area === null) {
            return ['publicPlaces' => null, 'unavailable' => null, 'point' => null];
        }

        $point = ['area' => $area, 'label' => (string) $location->label()];
        $centroid = $location->centroid();

        if ($centroid?->lat === null || $centroid->lng === null) {
            return ['publicPlaces' => null, 'unavailable' => PlacesUnavailable::noCoordinates(), 'point' => $point];
        }

        try {
            $places = app(NearbyPlacesSource::class)
                ->near($type, (float) $centroid->lat, (float) $centroid->lng, $this->withinKm, $this->openNow, (string) request()->ip());
        } catch (PlacesUnavailable $e) {
            return ['publicPlaces' => null, 'unavailable' => $e, 'point' => $point];
        }

        return ['publicPlaces' => $places, 'unavailable' => null, 'point' => $point];
    }
}
