<?php

declare(strict_types=1);

namespace App\Repositories\Concerns;

use App\Models\Item;
use App\Models\Place;
use App\Models\Seller;
use App\Search\SearchCandidate;
use App\Search\SearchCategories;
use App\Search\SearchQuery;
use App\Search\SearchText;
use App\Search\SearchWord;
use App\Serviceability\AroundPincode;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * The rows that may answer a search, light enough to rank in PHP. Every query
 * handed in is already limited to what customers may see.
 */
trait FindsSearchCandidates
{
    use MatchesSearchWords;

    /** Rows ranked per group. Beyond it, those named by the first word are kept first. */
    private const MOST_CANDIDATES = 1000;

    private const STORE_AREA = ['city', 'pincode', 'address_line', 'address_line_2', 'landmark'];

    private const PLACE_AREA = ['area', 'city', 'district', 'landmark', 'pincode'];

    /** @return Collection<int, SearchCandidate> */
    private function itemCandidates(Builder $items, SearchQuery $query, bool $all, SearchCategories $categories, ?AroundPincode $around): Collection
    {
        $categoryIds = $categories->idsFor($query);
        $soldBy = fn (Builder $any, SearchWord $word, array $columns) => $any->orWhereIn('items.seller_id', $this->orWhereAnyColumn(Seller::query()->select('id'), $columns, $word));

        return $this->candidates($items, 'name', $query, $all,
            fn (Builder $any, SearchWord $word) => $soldBy($this->orWhereWord($any, 'items.name', $word), $word, ['store_name']),
            fn (Builder $any, SearchWord $word) => $soldBy($any, $word, self::STORE_AREA),
            fn (Builder $any) => $any->orWhereIn('items.category_id', $categoryIds),
        )
            ->with(['seller:id,store_name,lat,lng,'.implode(',', self::STORE_AREA)])
            ->get(['items.id', 'items.name', 'items.category_id', 'items.seller_id'])
            ->toBase()
            ->map(fn (Item $item): SearchCandidate => new SearchCandidate(
                (int) $item->id,
                SearchText::fold($item->name),
                $categories->name($item->category_id),
                $categories->marketplace($item->category_id),
                SearchText::fold((string) $item->seller?->store_name),
                SearchText::join(...array_values($item->seller?->only(self::STORE_AREA) ?? [])),
                distanceKm: $around?->distanceTo($item->seller?->lat, $item->seller?->lng),
            ));
    }

    /**
     * A store is also found by what it sells.
     *
     * @param  ?list<int>  $serving  ids of the stores that sell to the customer; null when no location is chosen
     * @return Collection<int, SearchCandidate>
     */
    private function storeCandidates(Builder $stores, SearchQuery $query, bool $all, SearchCategories $categories, ?AroundPincode $around, ?array $serving): Collection
    {
        $categoryIds = $categories->idsFor($query);
        $sold = $all ? [] : $this->soldBySeller($query, $categoryIds, $categories);
        $serving = $serving === null ? null : array_flip($serving);

        return $this->candidates($stores, 'store_name', $query, $all,
            fn (Builder $any, SearchWord $word) => $this->orWhereWord($any, 'sellers.store_name', $word),
            fn (Builder $any, SearchWord $word) => $this->orWhereAnyColumn($any, array_map(fn (string $c): string => 'sellers.'.$c, self::STORE_AREA), $word),
            fn (Builder $any) => $any->orWhereIn('sellers.category_id', $categoryIds)
                ->orWhereHas('extraCategories', fn (Builder $extra) => $extra->whereKey($categoryIds))
                ->orWhereIn('sellers.id', array_keys($sold)),
        )
            ->setEagerLoads([])
            ->with('extraCategories:id')
            ->get()
            ->toBase()
            ->map(fn (Seller $store): SearchCandidate => new SearchCandidate(
                (int) $store->id,
                SearchText::fold($store->store_name),
                $categories->text($store->category_id, ...$store->extraCategories->modelKeys()),
                other: implode(' | ', $sold[(int) $store->id] ?? []),
                area: SearchText::join(...array_values($store->only(self::STORE_AREA))),
                reaches: $serving === null || isset($serving[(int) $store->id]),
                distanceKm: $around?->distanceTo($store->lat, $store->lng),
            ));
    }

    /** @return Collection<int, SearchCandidate> */
    private function placeCandidates(SearchQuery $query, bool $all, SearchCategories $categories, ?AroundPincode $around): Collection
    {
        $categoryIds = $categories->idsFor($query);

        return $this->candidates(Place::query()->listed()->with('subcategory:id,name,parent_id,is_active'), 'name', $query, $all,
            fn (Builder $any, SearchWord $word) => $this->orWhereWord($any, 'places.name', $word),
            fn (Builder $any, SearchWord $word) => $this->orWhereAnyColumn($any, self::PLACE_AREA, $word),
            fn (Builder $any) => $any->orWhereIn('places.category_id', $categoryIds)->orWhereIn('places.subcategory_id', $categoryIds),
        )
            ->get(['id', 'name', 'category_id', 'subcategory_id', 'lat', 'lng', ...self::PLACE_AREA])
            ->toBase()
            ->map(function (Place $place) use ($categories, $around): SearchCandidate {
                $distance = $around?->distanceTo($place->lat, $place->lng);

                return new SearchCandidate(
                    (int) $place->id,
                    SearchText::fold($place->name),
                    $categories->text($place->category_id, $place->subcategory?->is_active ? $place->subcategory_id : null),
                    area: SearchText::join(...array_values($place->only(self::PLACE_AREA))),
                    reaches: $around === null || $around->isAt($place->pincode) || $around->covers($place->pincode, $distance),
                    distanceKm: $distance,
                );
            });
    }

    /**
     * Any word in the name or category, or every word in the address: one
     * word in the address alone would fetch the whole city for "saree nashik".
     *
     * @param  'name'|'store_name'  $name  the column that names a row
     * @param  Closure(Builder, SearchWord): mixed  $named
     * @param  Closure(Builder, SearchWord): mixed  $located
     * @param  Closure(Builder): mixed  $filed
     */
    private function candidates(Builder $rows, string $name, SearchQuery $query, bool $all, Closure $named, Closure $located, Closure $filed): Builder
    {
        if (! $all) {
            $rows->where(function (Builder $any) use ($query, $named, $located, $filed): void {
                foreach ($query->words as $word) {
                    $named($any, $word);
                }

                $filed($any);
                $any->orWhere(function (Builder $every) use ($query, $located): void {
                    foreach ($query->words as $word) {
                        $every->where(fn (Builder $one) => $located($one, $word));
                    }
                });
            });
        }

        $first = ($query->words[0] ?? null)?->patterns()[0] ?? '%';

        return $rows->reorder()
            ->orderByRaw($name === 'store_name' ? 'case when store_name like ? then 0 else 1 end' : 'case when name like ? then 0 else 1 end', [$first])
            ->orderBy($name)
            ->limit(self::MOST_CANDIDATES);
    }

    /**
     * What each store sells that a word finds, as folded texts.
     *
     * @param  list<int>  $categoryIds
     * @return array<int, list<string>>
     */
    private function soldBySeller(SearchQuery $query, array $categoryIds, SearchCategories $categories): array
    {
        $sold = [];
        $onSale = fn (): Builder => Item::query()->sellable()->distinct()->limit(self::MOST_CANDIDATES);

        $named = $onSale()->where(function (Builder $any) use ($query): void {
            foreach ($query->words as $word) {
                $this->orWhereWord($any, 'items.name', $word);
            }
        })->orderBy('seller_id')->orderBy('name')->get(['seller_id', 'name']);

        foreach ($named as $item) {
            $sold[(int) $item->seller_id][] = SearchText::fold($item->name);
        }

        $filed = $categoryIds === [] ? [] : $onSale()->whereIn('category_id', $categoryIds)
            ->orderBy('seller_id')->orderBy('category_id')->get(['seller_id', 'category_id']);

        foreach ($filed as $item) {
            $sold[(int) $item->seller_id][] = $categories->text($item->category_id);
        }

        return $sold;
    }

    /** @param  list<string>  $columns */
    private function orWhereAnyColumn(Builder $any, array $columns, SearchWord $word): Builder
    {
        foreach ($columns as $column) {
            $this->orWhereWord($any, $column, $word);
        }

        return $any;
    }
}
