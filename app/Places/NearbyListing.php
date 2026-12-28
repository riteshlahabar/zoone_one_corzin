<?php

declare(strict_types=1);

namespace App\Places;

use App\Models\Category;
use App\Models\Place;
use App\Repositories\Contracts\CatalogRepositoryContract;
use App\Repositories\Contracts\NearbyPlaceRepositoryContract;
use App\Repositories\Contracts\PincodeRepositoryContract;
use App\Repositories\Contracts\PlaceRepositoryContract;
use App\Serviceability\AroundPincode;
use App\Support\MapPoint;
use App\Support\NearbyPlace;
use App\Support\Pincode;
use Illuminate\Database\Query\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/**
 * The admin's active places and the approved stores as one list, of every
 * marketplace category or of one: near a customer, else the nearest further
 * away, else all by name.
 *
 * `$gps` is where the customer really is, when they said so; without it
 * distances are from the centre of their pincode. A store is listed whether
 * or not it sells to the pincode: it can be visited.
 */
final class NearbyListing
{
    public const DEFAULT_KM = 5;

    /** Rows for the map of a list by name; the cards are paged in SQL. */
    private const ON_MAP = 100;

    public function __construct(
        private readonly PlaceRepositoryContract $places,
        private readonly NearbyPlaceRepositoryContract $stores,
        private readonly PincodeRepositoryContract $pincodes,
        private readonly CatalogRepositoryContract $catalog,
    ) {}

    /**
     * The active marketplace categories with a place or a store anywhere, A
     * to Z. No location narrows them: look() always finds the
     * nearest of each.
     *
     * @param  ?int  $keep  an active category to list even when it has nothing
     * @return Collection<int, Category>
     */
    public function categories(?int $keep = null): Collection
    {
        $ids = [...$this->places->categoryIds(), ...$this->stores->categoryIds(), ...($keep === null ? [] : [$keep])];

        return $this->catalog->marketplaceCategoryQuery()->active()->whereKey(array_unique($ids))->ordered()->get()->toBase();
    }

    /**
     * One page of what to show a customer at the pincode, or at none. Empty
     * only when nothing anywhere matches.
     *
     * @return NearbyPage<NearbyEntry>
     */
    public function look(?string $pincode, int $perPage, int $page = 1, ?int $categoryId = null, int $km = self::DEFAULT_KM, string $search = '', bool $openNow = false, ?MapPoint $gps = null): NearbyPage
    {
        $filters = ['search' => $search, 'open_now' => $openNow, 'category_id' => $categoryId];

        if (! Pincode::isValid((string) $pincode)) {
            return $this->byName($filters, NearbyReach::Everywhere, $perPage, $page);
        }

        $around = $this->area((string) $pincode, $km, $gps);
        $found = $this->sorted($around, $this->places->around($around, $filters), $this->stores->around($around, $filters));
        $reach = NearbyReach::Near;

        if (! $around->foundIn($found)) {
            if (! $around->isMeasured()) {
                return $this->byName($filters, NearbyReach::Unmeasured, $perPage, $page);
            }

            $found = $this->sorted($around, $this->places->nearest($around, $filters), $this->stores->nearest($around, $filters));
            $reach = NearbyReach::Further;
        }

        return NearbyPage::cut($found->take(NearbyPage::CAP), $reach, $found->count() > NearbyPage::CAP, $perPage, $page);
    }

    /**
     * What is within `$km`, nearest first, then what is in the pincode but
     * has no map location; at most NearbyPage::CAP.
     *
     * @return Collection<int, NearbyEntry> empty without a valid pincode
     */
    public function near(?string $pincode, ?int $categoryId = null, int $km = self::DEFAULT_KM, ?MapPoint $gps = null): Collection
    {
        if (! Pincode::isValid((string) $pincode)) {
            return new Collection;
        }

        $around = $this->area((string) $pincode, $km, $gps);
        $filters = ['category_id' => $categoryId];

        return $this->sorted($around, $this->places->around($around, $filters), $this->stores->around($around, $filters))
            ->take(NearbyPage::CAP);
    }

    /**
     * Others near the customer, or near the place itself when no pincode is
     * chosen; the same category first.
     *
     * @return Collection<int, NearbyEntry>
     */
    public function alsoNear(Place $place, ?string $pincode, int $limit, ?MapPoint $gps = null): Collection
    {
        $from = $pincode === null ? new MapPoint((float) $place->lat, (float) $place->lng) : $gps;

        [$same, $other] = $this->near($pincode ?? $place->pincode, gps: $from)
            ->reject(fn (NearbyEntry $e): bool => ! $e->isStore && $e->id === (int) $place->id)
            ->partition(fn (NearbyEntry $e): bool => in_array((int) $place->category_id, $e->categoryIds, true));

        return $same->concat($other)->take($limit)->values();
    }

    /**
     * Everything by name, without distance. The database pages the two
     * tables as one; only this page's rows and the map's are then loaded.
     *
     * @param  array{search: string, open_now: bool, category_id: ?int}  $filters
     * @return NearbyPage<NearbyEntry>
     */
    private function byName(array $filters, NearbyReach $reach, int $perPage, int $page): NearbyPage
    {
        $names = fn (): Builder => $this->places->names($filters)->unionAll($this->stores->names($filters));
        $ordered = fn (): Builder => $names()->orderBy('name')->orderBy('is_store')->orderBy('id');

        $total = $names()->getCountForPagination();
        $page = NearbyPage::clamp($page, $total, $perPage);
        $shown = $ordered()->forPage($page, $perPage)->get();
        $onMap = $ordered()->limit(self::ON_MAP)->get();

        $ids = $shown->concat($onMap)->groupBy('is_store')->map(fn (Collection $rows): array => $rows->pluck('id')->unique()->values()->all());
        $entries = $this->places->byIds($ids->get(0, []))->map(fn (Place $p): NearbyEntry => NearbyEntry::fromPlace($p, null))
            ->concat($this->stores->byIds($ids->get(1, []))->map(NearbyEntry::fromStore(...)))
            ->keyBy(fn (NearbyEntry $e): string => $e->key());
        $pick = fn (Collection $rows): Collection => $rows
            ->map(fn (object $row): ?NearbyEntry => $entries->get(($row->is_store ? 'store-' : 'place-').$row->id))->filter()->values();

        return new NearbyPage(new LengthAwarePaginator($pick($shown), $total, $perPage, $page), $pick($onMap), $reach);
    }

    /**
     * @param  Collection<int, Place>  $places
     * @param  Collection<int, NearbyPlace>  $stores
     * @return Collection<int, NearbyEntry>
     */
    private function sorted(AroundPincode $around, Collection $places, Collection $stores): Collection
    {
        return $places->map(fn (Place $p): NearbyEntry => NearbyEntry::fromPlace($p, $around->distanceTo($p->lat, $p->lng)))
            ->concat($stores->map(NearbyEntry::fromStore(...)))
            ->sort(fn (NearbyEntry $a, NearbyEntry $b): int => $around->rank($a->pincode, $a->distanceKm, $a->name)
                <=> $around->rank($b->pincode, $b->distanceKm, $b->name))
            ->values();
    }

    private function area(string $pincode, int $km, ?MapPoint $gps): AroundPincode
    {
        return new AroundPincode($pincode, $gps ?? $this->pincodes->located($pincode), (float) $km);
    }
}
