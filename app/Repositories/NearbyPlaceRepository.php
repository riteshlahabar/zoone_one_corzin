<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\PincodeCentroid;
use App\Models\Seller;
use App\Repositories\Contracts\NearbyPlaceRepositoryContract;
use App\Repositories\Contracts\PincodeRepositoryContract;
use App\Repositories\Contracts\ReviewRepositoryContract;
use App\Repositories\Contracts\SellerRepositoryContract;
use App\Serviceability\AroundPincode;
use App\Serviceability\Haversine;
use App\Support\NearbyPlace;
use App\Support\Pincode;
use App\Support\SellerRating;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/**
 * Nearby places, built on the store directory's own query so the two screens
 * cannot disagree about which stores are public: SellerRepository's
 * publiclyListedQuery() already selects APPROVED rows and public columns only,
 * and already knows the vertical and open-now filters.
 *
 * Which stores count as near is AroundPincode's rule. It returns one
 * neighbourhood's stores, few enough to sort and page in PHP, which is what a
 * distance or rating order needs.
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
        $directory = [
            'search' => (string) ($filters['search'] ?? ''),
            'business_type' => (string) ($filters['business_type'] ?? ''),
            'open_now' => (bool) ($filters['open_now'] ?? false),
        ];

        if (! Pincode::isValid($pincode)) {
            return $this->unmeasuredPage($directory, $perPage, $page);
        }

        $radius = (int) ($filters['within_km'] ?? self::RADII_KM[0]);
        $radius = in_array($radius, self::RADII_KM, true) ? $radius : self::RADII_KM[0];
        $around = new AroundPincode($pincode, $this->pincodes->located($pincode), (float) $radius);
        $places = $this->sort($this->around($around, $directory), (string) ($filters['sort'] ?? 'nearest'), $around)->values();

        return new LengthAwarePaginator(
            $places->forPage($page, $perPage)->values(),
            $places->count(),
            $perPage,
            $page,
        );
    }

    public function around(AroundPincode $around, array $filters = []): Collection
    {
        // Distance narrows the map; coverage still decides who may sell here.
        $categoryId = $filters['category_id'] ?? null;
        $stores = $this->sellers->publiclyListedQuery($filters + ['serves_pincode' => $around->pincode], 'name')
            ->with('extraCategories:id')
            ->when($categoryId !== null, fn (Builder $q) => $q->where(fn (Builder $in) => $in->where('category_id', $categoryId)
                ->orWhereHas('extraCategories', fn (Builder $extra) => $extra->whereKey($categoryId))));

        return $this->rows($around->narrow($stores)->get(), fn (Seller $store): ?float => $around->distanceTo($store->lat, $store->lng))
            ->filter(fn (NearbyPlace $p): bool => $around->covers($p->store->pincode, $p->distanceKm))
            ->values();
    }

    public function categoryIds(?AroundPincode $around): array
    {
        // Only what the question needs, not the cards' hours and ratings.
        $stores = $this->sellers->publiclyListedQuery($around === null ? [] : ['serves_pincode' => $around->pincode])
            ->setEagerLoads([])
            ->with('extraCategories:id')
            ->select(['id', 'category_id', 'pincode', 'lat', 'lng']);

        return ($around?->narrow($stores) ?? $stores)->get()
            ->filter(fn (Seller $s): bool => $around === null || $around->covers($s->pincode, $around->distanceTo($s->lat, $s->lng)))
            ->flatMap(fn (Seller $s): array => [$s->category_id, ...$s->extraCategories->modelKeys()])
            ->filter()->map(fn (int|string $id): int => (int) $id)->unique()->values()->all();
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
     * No pincode chosen: the directory's own SQL pagination, alphabetical.
     *
     * @param  array{search: string, business_type: string, open_now: bool}  $directory
     */
    private function unmeasuredPage(array $directory, int $perPage, int $page): LengthAwarePaginator
    {
        $paginator = $this->sellers
            ->publiclyListedQuery($directory, 'name')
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
        return $this->rows($stores, fn (Seller $store): ?float => $from === null || ! $store->hasLocation() ? null : Haversine::kilometres(
            $from->lat,
            $from->lng,
            (float) $store->lat,
            (float) $store->lng,
        ));
    }

    /**
     * @param  Collection<int, Seller>  $stores
     * @param  Closure(Seller): ?float  $distance
     * @return Collection<int, NearbyPlace>
     */
    private function rows(Collection $stores, Closure $distance): Collection
    {
        $ratings = $this->reviews->ratingsForSellers($stores->pluck('id')->all());

        return $stores->map(fn (Seller $store): NearbyPlace => new NearbyPlace(
            $store,
            $distance($store),
            $ratings[$store->id] ?? SellerRating::none(),
        ))->values();
    }

    /**
     * @param  Collection<int, NearbyPlace>  $places
     * @return Collection<int, NearbyPlace>
     */
    private function sort(Collection $places, string $sort, AroundPincode $around): Collection
    {
        return match ($sort) {
            'rating' => $places->sortBy([
                fn (NearbyPlace $a, NearbyPlace $b): int => $b->rating->average <=> $a->rating->average,
                fn (NearbyPlace $a, NearbyPlace $b): int => $b->rating->count <=> $a->rating->count,
                fn (NearbyPlace $a, NearbyPlace $b): int => ($a->distanceKm ?? INF) <=> ($b->distanceKm ?? INF),
            ]),
            'name' => $places->sortBy(fn (NearbyPlace $p): string => mb_strtolower($p->store->store_name)),
            default => $places->sort(fn (NearbyPlace $a, NearbyPlace $b): int => $around->rank($a->store->pincode, $a->distanceKm, $a->store->store_name)
                <=> $around->rank($b->store->pincode, $b->distanceKm, $b->store->store_name)),
        };
    }
}
