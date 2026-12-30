<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Enums\BusinessType;
use App\Models\Place;
use App\Models\Review;
use App\Models\Seller;
use App\Models\TraderDetail;
use App\Models\TraderProduct;
use App\Places\NearbyPage;
use App\Repositories\Concerns\NarrowsTraders;
use App\Repositories\Contracts\PlaceRepositoryContract;
use App\Repositories\Contracts\SellerRepositoryContract;
use App\Repositories\Contracts\TraderDetailRepositoryContract;
use App\Repositories\Contracts\TraderListRepositoryContract;
use App\Serviceability\AroundPincode;
use App\Trader\TraderFilters;
use App\Trader\TraderOwner;
use App\Trader\TraderProfile;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Collection;

final class TraderListRepository implements TraderListRepositoryContract
{
    use NarrowsTraders;

    public function __construct(
        private readonly SellerRepositoryContract $sellers,
        private readonly PlaceRepositoryContract $places,
        private readonly TraderDetailRepositoryContract $details,
    ) {}

    public function rows(TraderFilters $filters): QueryBuilder
    {
        $rows = $this->storeRows($filters)->toBase();

        return $filters->verifiedOnly ? $rows : $rows->unionAll($this->placeRows($filters)->toBase());
    }

    public function around(AroundPincode $around, TraderFilters $filters): Collection
    {
        $sources = $filters->verifiedOnly ? [$this->storeRows($filters)] : [$this->storeRows($filters), $this->placeRows($filters)];

        return collect($sources)
            ->flatMap(fn (Builder $rows): Collection => $around->nearestFirst($around->narrow($rows->addSelect(['lat', 'lng', 'pincode'])))
                ->limit(NearbyPage::CAP + 1)->get()->toBase())
            ->map(fn (Model $row): object => (object) [
                ...$row->only(['id', 'name', 'is_store', 'rating', 'reviews', 'pincode']),
                'distance_km' => $around->distanceTo($row->lat, $row->lng),
            ])
            ->filter(fn (object $row): bool => $around->covers($row->pincode, $row->distance_km))
            ->values();
    }

    public function profiles(Collection $rows): Collection
    {
        $ids = $rows->groupBy('is_store')->map(fn (Collection $of): array => $of->pluck('id')->all());
        $stores = $this->stores()->whereKey($ids->get(1, []))->get()->keyBy('id');
        $places = $this->placesOfType()->whereKey($ids->get(0, []))->get()->keyBy('id');
        $details = TraderDetail::query()->with('dealsIn:id,name,parent_id,is_active')
            ->where(fn (Builder $q) => $q->whereIn('seller_id', $ids->get(1, []))->orWhereIn('place_id', $ids->get(0, [])))
            ->get()->keyBy(fn (TraderDetail $detail): string => TraderOwner::of($detail)->key());

        return $rows
            ->map(function (object $row) use ($stores, $places, $details): ?TraderProfile {
                $trader = $row->is_store ? $stores->get($row->id) : $places->get($row->id);

                return $trader === null ? null : new TraderProfile($trader, $details->get(TraderProfile::ownerOf($trader)->key()));
            })
            ->filter()->values();
    }

    public function find(TraderOwner $owner): ?TraderProfile
    {
        $trader = $owner->isStore() ? $this->sellers->findPubliclyListed((int) $owner->sellerId) : $this->places->findListed((int) $owner->placeId);
        $type = $trader instanceof Seller ? $trader->businessType() : $trader?->category->businessType();

        return $type === BusinessType::MarketYard ? new TraderProfile($trader, $this->details->of($owner)) : null;
    }

    public function productNames(Collection $traders): array
    {
        [$stores, $places] = $traders->partition(fn (TraderProfile $trader): bool => $trader->isStore());

        return TraderProduct::query()->where('is_active', true)
            ->where(fn (Builder $q) => $q->whereIn('seller_id', $stores->map->id()->all())->orWhereIn('place_id', $places->map->id()->all()))
            ->distinct()->orderBy('name')->get(['seller_id', 'place_id', 'name'])
            ->groupBy(fn (TraderProduct $product): string => TraderOwner::of($product)->key())
            ->map(fn (Collection $products): array => $products->pluck('name')->all())->all();
    }

    public function markets(?Collection $rows): array
    {
        $stores = $rows === null ? $this->stores()->reorder()->select('sellers.id') : $rows->where('is_store', 1)->pluck('id');
        $places = $rows === null ? $this->placesOfType()->select('id') : $rows->where('is_store', 0)->pluck('id');

        return TraderDetail::query()->whereNotNull('market_name')
            ->where(fn (Builder $q) => $q->whereIn('seller_id', $stores)->orWhereIn('place_id', $places))
            ->orderBy('market_name')->distinct()->pluck('market_name')
            ->unique(fn (string $name): string => mb_strtolower($name))->values()->all();
    }

    private function storeRows(TraderFilters $filters): Builder
    {
        return $this->narrow($this->stores()->reorder(), $filters, 'seller_id', ['store_name', 'city', 'pincode'])
            ->select(['sellers.id', 'store_name as name'])->selectRaw('1 as is_store')
            ->addSelect($this->rating('seller_id', 'sellers.id'));
    }

    private function placeRows(TraderFilters $filters): Builder
    {
        return $this->narrow($this->placesOfType(), $filters, 'place_id', ['name', 'area', 'city', 'pincode'])
            ->select(['places.id', 'name'])->selectRaw('0 as is_store')
            ->addSelect($this->rating('place_id', 'places.id'));
    }

    /** Public columns only: the store directory's own query decides who is listed. */
    private function stores(): Builder
    {
        return $this->sellers->publiclyListedQuery(['business_type' => BusinessType::MarketYard->value])->setEagerLoads([]);
    }

    private function placesOfType(): Builder
    {
        return Place::query()->listed()->whereHas('category', fn (Builder $category) => $category->ofBusinessType(BusinessType::MarketYard));
    }

    /** @return array<string, Builder> */
    private function rating(string $owner, string $id): array
    {
        $reviews = fn (string $value): Builder => Review::query()->published()->whereColumn('reviews.'.$owner, $id)->selectRaw($value);

        return ['rating' => $reviews('coalesce(avg(rating), 0)'), 'reviews' => $reviews('count(*)')];
    }
}
