<?php

declare(strict_types=1);

namespace App\Pump;

use App\Enums\BusinessType;
use App\Models\Place;
use App\Places\NearbyPage;
use App\Places\NearbyReach;
use App\Repositories\Contracts\NearbyPlaceRepositoryContract;
use App\Repositories\Contracts\OpenReviewRepositoryContract;
use App\Repositories\Contracts\PincodeRepositoryContract;
use App\Repositories\Contracts\PlaceRepositoryContract;
use App\Repositories\Contracts\PumpStationRepositoryContract;
use App\Repositories\Contracts\ReviewRepositoryContract;
use App\Serviceability\AroundPincode;
use App\Support\MapPoint;
use App\Support\NearbyPlace;
use App\Support\Pincode;
use App\Support\SellerRating;
use App\Support\ShopPin;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/**
 * Petrol pumps for customers: the approved stores and the admin's places as
 * one list. Distances follow Nearby Places: from the customer's GPS point when
 * they gave it, else from the centre of their pincode, up to its widest
 * distance. Without a location every pump is listed, by name.
 */
final class PumpListing
{
    public const SORTS = ['recommended' => 'Recommended', 'rating' => 'Top rated', 'name' => 'Name A–Z'];

    public function __construct(
        private readonly PumpStationRepositoryContract $pumps,
        private readonly NearbyPlaceRepositoryContract $stores,
        private readonly PlaceRepositoryContract $places,
        private readonly PincodeRepositoryContract $pincodes,
        private readonly ReviewRepositoryContract $storeReviews,
        private readonly OpenReviewRepositoryContract $reviews,
    ) {}

    /** The widest distance of Nearby Places, in km. */
    public static function reachKm(): int
    {
        return max(NearbyPlaceRepositoryContract::RADII_KM);
    }

    public function look(PumpListFilters $filters, string $sort, ?string $pincode, ?MapPoint $gps, int $perPage, int $page): PumpPage
    {
        $around = $this->around($pincode, $gps);
        $all = $this->pumps->spots(new PumpListFilters, $around);
        $found = $this->sort($filters->isEmpty() ? $all : $this->pumps->spots($filters, $around)->filter($filters->covers(...)), $sort);
        $page = NearbyPage::clamp($page, $found->count(), $perPage);
        $rows = $this->load($found->forPage($page, $perPage)->values(), $around !== null);

        return new PumpPage(
            new NearbyPage(new LengthAwarePaginator($rows, $found->count(), $perPage, $page), $rows, $around === null ? NearbyReach::Everywhere : NearbyReach::of($around)),
            $all->map(fn (PumpSpot $spot): string => $spot->area)->filter()
                ->keyBy(fn (string $area): string => mb_strtolower($area))->sortKeys()->values()->all(),
        );
    }

    /** An approved store of this type; null for any other id. */
    public function store(int $id, ?string $pincode, ?MapPoint $gps): ?PumpStation
    {
        $row = $this->stores->find($id, $pincode, $gps);

        return $row?->store->businessType() !== BusinessType::PetrolPump ? null
            : PumpStation::ofStore($row, $this->pumps->offers(true, [$id])[$id]);
    }

    /** An active place of this type the admin added; null for any other id. */
    public function place(int $id, ?string $pincode, ?MapPoint $gps): ?PumpStation
    {
        $place = $this->places->findListed($id);

        return $place?->category?->businessType() !== BusinessType::PetrolPump ? null : PumpStation::ofPlace(
            $place, $this->around($pincode, $gps)?->distanceTo($place->lat, $place->lng),
            $this->reviews->ratingsForPlaces([$id])[$id], $this->pumps->offers(false, [$id])[$id],
        );
    }

    /**
     * Other pumps near the customer, or near this one when no location is chosen.
     *
     * @return Collection<int, PumpStation>
     */
    public function othersNear(PumpStation $pump, ?string $pincode, ?MapPoint $gps, int $limit): Collection
    {
        $chosen = $this->around($pincode, $gps);
        $lat = $pump->source->lat;
        $around = $chosen ?? $this->around($pump->source->pincode, $lat === null ? null : new MapPoint((float) $lat, (float) $pump->source->lng));

        return $this->load($this->sort($this->pumps->spots(new PumpListFilters, $around), 'recommended')
            ->reject(fn (PumpSpot $spot): bool => $spot->key() === $pump->key())->take($limit)->values(), $chosen !== null);
    }

    private function around(?string $pincode, ?MapPoint $gps): ?AroundPincode
    {
        return Pincode::isValid((string) $pincode)
            ? new AroundPincode((string) $pincode, $gps ?? $this->pincodes->located((string) $pincode), (float) self::reachKm())
            : null;
    }

    /**
     * Recommended is nearest first; without distances, by name.
     *
     * @param  Collection<int, PumpSpot>  $spots
     * @return Collection<int, PumpSpot>
     */
    private function sort(Collection $spots, string $sort): Collection
    {
        $ratings = $sort === 'rating' ? $this->ratings($spots) : [];

        return $spots->sortBy(fn (PumpSpot $spot): array => match ($sort) {
            'rating' => [-$ratings[$spot->key()]->average, -$ratings[$spot->key()]->count, ...AroundPincode::rank($spot->distanceKm, $spot->name)],
            'name' => [mb_strtolower($spot->name), $spot->key()],
            default => [...AroundPincode::rank($spot->distanceKm, $spot->name), $spot->key()],
        })->values();
    }

    /**
     * @param  Collection<int, PumpSpot>  $spots
     * @return array<string, SellerRating> by PumpSpot::key()
     */
    private function ratings(Collection $spots): array
    {
        [$stores, $places] = $this->ids($spots);
        $byKey = [];

        foreach ([[true, $this->storeReviews->ratingsForSellers($stores)], [false, $this->reviews->ratingsForPlaces($places)]] as [$isStore, $ratings]) {
            foreach ($ratings as $id => $rating) {
                $byKey[PumpSpot::keyOf($isStore, $id)] = $rating;
            }
        }

        return $byKey;
    }

    /**
     * @param  Collection<int, PumpSpot>  $spots
     * @param  bool  $measured  whether the distances are the customer's, so they are shown
     * @return Collection<int, PumpStation> in the same order
     */
    private function load(Collection $spots, bool $measured): Collection
    {
        [$storeIds, $placeIds] = $this->ids($spots);
        $stores = $this->stores->byIds($storeIds)->keyBy(fn (NearbyPlace $row): int => (int) $row->store->id);
        $places = $this->pumps->places($placeIds);
        $offers = [true => $this->pumps->offers(true, $storeIds), false => $this->pumps->offers(false, $placeIds)];
        $ratings = $this->reviews->ratingsForPlaces($placeIds);
        $middles = $this->pincodes->locatedAmong($stores->map(fn (NearbyPlace $row): string => (string) $row->store->pincode)->unique()->values()->all());

        return $spots->map(function (PumpSpot $spot) use ($stores, $places, $offers, $ratings, $middles, $measured): ?PumpStation {
            $km = $measured ? $spot->distanceKm : null;
            $offer = $offers[$spot->isStore][$spot->id];

            if (! $spot->isStore) {
                $place = $places->get($spot->id);

                return $place instanceof Place ? PumpStation::ofPlace($place, $km, $ratings[$spot->id], $offer) : null;
            }

            $row = $stores->get($spot->id);

            return $row === null ? null : PumpStation::ofStore(
                new NearbyPlace($row->store, $km, $row->rating, ShopPin::isMiddle($row->store, $middles[$row->store->pincode] ?? null)), $offer);
        })->filter()->values();
    }

    /**
     * @param  Collection<int, PumpSpot>  $spots
     * @return array{0: list<int>, 1: list<int>} of the stores and of the places
     */
    private function ids(Collection $spots): array
    {
        [$stores, $places] = $spots->partition(fn (PumpSpot $spot): bool => $spot->isStore);

        return [$stores->map(fn (PumpSpot $spot): int => $spot->id)->values()->all(), $places->map(fn (PumpSpot $spot): int => $spot->id)->values()->all()];
    }
}
