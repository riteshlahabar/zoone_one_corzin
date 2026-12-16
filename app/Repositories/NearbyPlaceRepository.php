<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\PincodeCentroid;
use App\Models\Seller;
use App\Repositories\Contracts\NearbyPlaceRepositoryContract;
use App\Repositories\Contracts\PincodeRepositoryContract;
use App\Repositories\Contracts\ReviewRepositoryContract;
use App\Repositories\Contracts\SellerRepositoryContract;
use App\Serviceability\Haversine;
use App\Support\NearbyPlace;
use App\Support\Pincode;
use App\Support\SellerRating;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/**
 * Nearby places, built on the store directory's own query so the two screens
 * cannot disagree about which stores are public: SellerRepository's
 * publiclyListedQuery() already selects APPROVED rows and public columns only,
 * and already knows the vertical and open-now filters.
 *
 * Distance is two steps, as in ServingStoreRepository and for the same reason
 * (no raw SQL): Seller::withinBox() narrows in SQL, Haversine trims the
 * corners in PHP. The box is the chosen radius around one pincode, so the rows
 * it returns are one neighbourhood's stores — few enough to sort and page in
 * PHP, which is what a distance or rating order needs.
 */
final class NearbyPlaceRepository implements NearbyPlaceRepositoryContract
{
    public function __construct(
        private readonly SellerRepositoryContract $sellers,
        private readonly PincodeRepositoryContract $pincodes,
        private readonly ReviewRepositoryContract $reviews,
    ) {}

    public function page(array $filters, int $perPage, int $page): LengthAwarePaginator
    {
        $pincode = (string) ($filters['pincode'] ?? '');
        $centroid = Pincode::isValid($pincode) ? $this->pincodes->located($pincode) : null;
        $directory = [
            'search' => (string) ($filters['search'] ?? ''),
            'business_type' => (string) ($filters['business_type'] ?? ''),
            'open_now' => (bool) ($filters['open_now'] ?? false),
        ];

        if ($centroid === null) {
            return $this->unmeasuredPage($directory, $pincode, $perPage, $page);
        }

        $radius = (int) ($filters['within_km'] ?? self::RADII_KM[0]);
        $radius = in_array($radius, self::RADII_KM, true) ? $radius : self::RADII_KM[0];

        $places = $this->measure(
            // Distance narrows the map; coverage still decides who may sell here.
            $this->sellers->publiclyListedQuery($directory + ['serves_pincode' => $pincode], 'name')
                ->withinBox($centroid->lat, $centroid->lng, (float) $radius)
                ->get(),
            $centroid,
        )->filter(fn (NearbyPlace $p): bool => $p->distanceKm <= $radius);

        $places = $this->sort($places, (string) ($filters['sort'] ?? 'nearest'))->values();

        return new LengthAwarePaginator(
            $places->forPage($page, $perPage)->values(),
            $places->count(),
            $perPage,
            $page,
        );
    }

    public function find(int $sellerId, ?string $pincode): ?NearbyPlace
    {
        $store = $this->sellers->findPubliclyListed($sellerId);

        if ($store === null) {
            return null;
        }

        $centroid = Pincode::isValid((string) $pincode) ? $this->pincodes->located((string) $pincode) : null;

        return $this->measure(new Collection([$store]), $centroid)->first();
    }

    public function alsoNearby(Seller $place, ?string $pincode, int $limit): Collection
    {
        $centroid = Pincode::isValid((string) $pincode) ? $this->pincodes->located((string) $pincode) : null;
        $sameVertical = ['business_type' => (string) $place->businessType()?->value, 'serves_pincode' => $pincode];

        $query = $this->sellers->publiclyListedQuery($sameVertical, 'name')->whereKeyNot($place->id);

        if ($centroid === null) {
            return $this->measure($query->limit($limit)->get(), null);
        }

        return $this->measure(
            $query->withinBox($centroid->lat, $centroid->lng, (float) max(self::RADII_KM))->get(),
            $centroid,
        )->sortBy('distanceKm')->take($limit)->values();
    }

    /**
     * No measurable location: the directory's own SQL pagination, alphabetical,
     * narrowed to stores serving the pincode when one is set.
     *
     * @param  array{search: string, business_type: string, open_now: bool}  $directory
     */
    private function unmeasuredPage(array $directory, string $pincode, int $perPage, int $page): LengthAwarePaginator
    {
        $paginator = $this->sellers
            ->publiclyListedQuery($directory + ['serves_pincode' => $pincode], 'name')
            ->paginate($perPage, ['*'], 'page', $page);

        $paginator->setCollection($this->measure($paginator->getCollection(), null));

        return $paginator;
    }

    /**
     * @param  Collection<int, Seller>  $stores
     * @return Collection<int, NearbyPlace>
     */
    private function measure(Collection $stores, ?PincodeCentroid $from): Collection
    {
        $ratings = $this->reviews->ratingsForSellers($stores->pluck('id')->all());

        return $stores->map(fn (Seller $store): NearbyPlace => new NearbyPlace(
            $store,
            $from === null || ! $store->hasLocation() ? null : Haversine::kilometres(
                $from->lat,
                $from->lng,
                (float) $store->lat,
                (float) $store->lng,
            ),
            $ratings[$store->id] ?? SellerRating::none(),
        ))->values();
    }

    /**
     * @param  Collection<int, NearbyPlace>  $places
     * @return Collection<int, NearbyPlace>
     */
    private function sort(Collection $places, string $sort): Collection
    {
        return match ($sort) {
            'rating' => $places->sortBy([
                fn (NearbyPlace $a, NearbyPlace $b): int => $b->rating->average <=> $a->rating->average,
                fn (NearbyPlace $a, NearbyPlace $b): int => $b->rating->count <=> $a->rating->count,
                fn (NearbyPlace $a, NearbyPlace $b): int => $a->distanceKm <=> $b->distanceKm,
            ]),
            'name' => $places->sortBy(fn (NearbyPlace $p): string => mb_strtolower($p->store->store_name)),
            default => $places->sortBy(fn (NearbyPlace $p): float => (float) $p->distanceKm),
        };
    }
}
