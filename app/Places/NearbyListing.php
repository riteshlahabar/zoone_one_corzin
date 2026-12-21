<?php

declare(strict_types=1);

namespace App\Places;

use App\Models\Place;
use App\Repositories\Contracts\NearbyPlaceRepositoryContract;
use App\Repositories\Contracts\PincodeRepositoryContract;
use App\Repositories\Contracts\PlaceRepositoryContract;
use App\Serviceability\AroundPincode;
use App\Support\NearbyPlace;
use App\Support\Pincode;
use Illuminate\Support\Collection;

/**
 * What is near a pincode: the admin's active places, and with no type chosen
 * the approved stores too. The pincode's own come first, then the nearest.
 */
final class NearbyListing
{
    public const DEFAULT_KM = 5;

    public function __construct(
        private readonly PlaceRepositoryContract $places,
        private readonly NearbyPlaceRepositoryContract $stores,
        private readonly PincodeRepositoryContract $pincodes,
    ) {}

    /** @return Collection<int, NearbyEntry> empty without a valid pincode */
    public function near(?string $pincode, ?PlaceType $type = null, int $km = self::DEFAULT_KM, string $search = '', bool $openNow = false): Collection
    {
        if (! Pincode::isValid((string) $pincode)) {
            return new Collection;
        }

        $around = new AroundPincode((string) $pincode, $this->pincodes->located((string) $pincode), (float) $km);

        $entries = $this->places->around($around, $type, $search)
            ->map(fn (Place $p): NearbyEntry => NearbyEntry::fromPlace($p, $around->distanceTo($p->lat, $p->lng)))
            ->when($openNow, fn (Collection $open) => $open->filter(fn (NearbyEntry $e): bool => $e->openNow === true));

        if ($type === null) {
            $entries = $entries->concat($this->stores->around($around, ['search' => $search, 'open_now' => $openNow])
                ->map(fn (NearbyPlace $row): NearbyEntry => NearbyEntry::fromStore($row)));
        }

        return $entries
            ->sort(fn (NearbyEntry $a, NearbyEntry $b): int => $around->rank($a->pincode, $a->distanceKm, $a->name)
                <=> $around->rank($b->pincode, $b->distanceKm, $b->name))
            ->values();
    }

    /**
     * Others near the customer, or near the place itself when no pincode is
     * chosen; the same type first.
     *
     * @return Collection<int, NearbyEntry>
     */
    public function alsoNear(Place $place, ?string $pincode, int $limit): Collection
    {
        [$same, $other] = $this->near($pincode ?? $place->pincode)
            ->reject(fn (NearbyEntry $e): bool => ! $e->isStore && $e->id === (int) $place->id)
            ->partition(fn (NearbyEntry $e): bool => $e->type === $place->type);

        return $same->concat($other)->take($limit)->values();
    }
}
