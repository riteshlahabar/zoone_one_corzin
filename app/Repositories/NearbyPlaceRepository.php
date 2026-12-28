<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\PincodeCentroid;
use App\Models\Seller;
use App\Places\NearbyPage;
use App\Places\NearbyReach;
use App\Repositories\Contracts\NearbyPlaceRepositoryContract;
use App\Repositories\Contracts\PincodeRepositoryContract;
use App\Repositories\Contracts\ReviewRepositoryContract;
use App\Repositories\Contracts\SellerRepositoryContract;
use App\Serviceability\AroundPincode;
use App\Serviceability\Haversine;
use App\Support\MapPoint;
use App\Support\NearbyPlace;
use App\Support\Pincode;
use App\Support\SellerRating;
use App\Support\ShopPin;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Nearby places, built on the store directory's own query so the two screens
 * cannot disagree about which stores are public: SellerRepository's
 * publiclyListedQuery() already selects APPROVED rows and public columns only,
 * and already knows the vertical and open-now filters.
 *
 * Which stores count as near is AroundPincode's rule, whether or not they sell
 * to the customer's pincode. At most the nearest NearbyPage::CAP are loaded,
 * few enough to sort and page in PHP, which is what a distance or rating order
 * needs.
 */
final class NearbyPlaceRepository implements NearbyPlaceRepositoryContract
{
    public function __construct(
        private readonly SellerRepositoryContract $sellers,
        private readonly PincodeRepositoryContract $pincodes,
        private readonly ReviewRepositoryContract $reviews,
    ) {}

    public function page(array $filters, int $perPage, int $page): NearbyPage
    {
        $pincode = (string) ($filters['pincode'] ?? '');
        $directory = [
            'search' => (string) ($filters['search'] ?? ''),
            'business_type' => (string) ($filters['business_type'] ?? ''),
            'open_now' => (bool) ($filters['open_now'] ?? false),
        ];

        if (! Pincode::isValid($pincode)) {
            return $this->pageByName($directory, NearbyReach::Everywhere, $perPage, $page);
        }

        $radius = (int) ($filters['within_km'] ?? self::RADII_KM[0]);
        $radius = in_array($radius, self::RADII_KM, true) ? $radius : self::RADII_KM[0];
        $around = new AroundPincode($pincode, $this->from($pincode, $filters['gps'] ?? null), (float) $radius);
        $found = $this->around($around, $directory);
        $reach = NearbyReach::Near;

        if (! $around->foundIn($found)) {
            if (! $around->isMeasured()) {
                return $this->pageByName($directory, NearbyReach::Unmeasured, $perPage, $page);
            }

            $found = $this->nearest($around, $directory);
            $reach = NearbyReach::Further;
        }

        // Cut to the nearest first; the chosen order is within those.
        $kept = $this->sort($found, 'nearest', $around)->take(NearbyPage::CAP);

        return NearbyPage::cut(
            $this->sort($kept, (string) ($filters['sort'] ?? 'nearest'), $around)->values(),
            $reach, $found->count() > NearbyPage::CAP, $perPage, $page,
        );
    }

    public function around(AroundPincode $around, array $filters = []): Collection
    {
        return $this->nearestOf($around->narrow($this->matching($filters)), $around)
            ->filter(fn (NearbyPlace $p): bool => $around->covers($p->store->pincode, $p->distanceKm))
            ->values();
    }

    public function nearest(AroundPincode $around, array $filters = []): Collection
    {
        return $this->nearestOf($this->matching($filters), $around);
    }

    public function names(array $filters): QueryBuilder
    {
        return $this->matching($filters)->reorder()->setEagerLoads([])
            ->select(['id', 'store_name as name'])->selectRaw('1 as is_store')->toBase();
    }

    public function byIds(array $ids): Collection
    {
        return $this->measure($this->matching([])->whereKey($ids)->get(), null);
    }

    public function categoryIds(): array
    {
        $stores = fn (): Builder => $this->sellers->publiclyListedQuery()->reorder()->setEagerLoads([]);
        $further = DB::table('seller_categories')->whereIn('seller_id', $stores()->select('id'))->distinct()->pluck('category_id');

        return $stores()->select('category_id')->distinct()->pluck('category_id')->concat($further)
            ->filter()->map(fn (int|string $id): int => (int) $id)->unique()->values()->all();
    }

    public function find(int $sellerId, ?string $pincode, ?MapPoint $gps = null): ?NearbyPlace
    {
        $store = $this->sellers->findPubliclyListed($sellerId);

        if ($store === null) {
            return null;
        }

        return $this->measure(new Collection([$store]), $this->from($pincode, $gps))->first();
    }

    public function alsoNearby(Seller $place, ?string $pincode, int $limit, ?MapPoint $gps = null): Collection
    {
        $from = $this->from($pincode, $gps);
        $sameVertical = ['business_type' => (string) $place->businessType()?->value];

        if ($from === null) {
            // Nothing to measure from, so those that sell to the customer are the better guess.
            return $this->measure($this->sellers->publiclyListedQuery($sameVertical + ['serves_pincode' => $pincode], 'name')
                ->whereKeyNot($place->id)->limit($limit)->get(), null);
        }

        $around = new AroundPincode((string) $pincode, $from, (float) max(self::RADII_KM));

        return $this->sort($this->around($around, $sameVertical), 'nearest', $around)
            ->reject(fn (NearbyPlace $p): bool => $p->store->is($place))->take($limit)->values();
    }

    /** What distances are measured from: where the customer really is, else the centre of the pincode. */
    private function from(?string $pincode, ?MapPoint $gps): MapPoint|PincodeCentroid|null
    {
        return Pincode::isValid((string) $pincode) ? $gps ?? $this->pincodes->located((string) $pincode) : null;
    }

    /**
     * The directory's own SQL pagination, alphabetical, with no distance.
     *
     * @param  array{search: string, business_type: string, open_now: bool}  $directory
     * @return NearbyPage<NearbyPlace>
     */
    private function pageByName(array $directory, NearbyReach $reach, int $perPage, int $page): NearbyPage
    {
        $query = $this->sellers->publiclyListedQuery($directory, 'name');
        $total = $query->toBase()->getCountForPagination();
        $page = NearbyPage::clamp($page, $total, $perPage);
        $rows = $this->measure($query->forPage($page, $perPage)->get(), null);

        return new NearbyPage(new LengthAwarePaginator($rows, $total, $perPage, $page), $rows, $reach);
    }

    /**
     * Publicly listed stores, each with its further categories.
     *
     * @param  array{search?: string, business_type?: string, open_now?: bool, category_id?: ?int}  $filters
     */
    private function matching(array $filters): Builder
    {
        $categoryId = $filters['category_id'] ?? null;

        return $this->sellers->publiclyListedQuery($filters, 'name')
            ->with('extraCategories:id')
            ->when($categoryId !== null, fn (Builder $q) => $q->where(fn (Builder $in) => $in->where('category_id', $categoryId)
                ->orWhereHas('extraCategories', fn (Builder $extra) => $extra->whereKey($categoryId))));
    }

    /** @return Collection<int, NearbyPlace> */
    private function nearestOf(Builder $stores, AroundPincode $around): Collection
    {
        return $this->rows($around->nearestFirst($stores)->limit(NearbyPage::CAP + 1)->get(),
            fn (Seller $store): ?float => $around->distanceTo($store->lat, $store->lng));
    }

    /**
     * @param  Collection<int, Seller>  $stores
     * @return Collection<int, NearbyPlace>
     */
    private function measure(Collection $stores, MapPoint|PincodeCentroid|null $from): Collection
    {
        return $this->rows($stores, $from === null ? null : fn (Seller $store): ?float => ! $store->hasLocation() ? null : Haversine::kilometres(
            $from->lat,
            $from->lng,
            (float) $store->lat,
            (float) $store->lng,
        ));
    }

    /**
     * @param  Collection<int, Seller>  $stores
     * @param  ?Closure(Seller): ?float  $distance  null when nothing is measured
     * @return Collection<int, NearbyPlace>
     */
    private function rows(Collection $stores, ?Closure $distance): Collection
    {
        $ratings = $this->reviews->ratingsForSellers($stores->pluck('id')->all());
        $middles = $distance === null ? [] : $this->pincodes->locatedAmong($stores->pluck('pincode')->unique()->values()->all());

        return $stores->map(fn (Seller $store): NearbyPlace => new NearbyPlace(
            $store,
            $distance === null ? null : $distance($store),
            $ratings[$store->id] ?? SellerRating::none(),
            ShopPin::isMiddle($store, $middles[$store->pincode] ?? null),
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
