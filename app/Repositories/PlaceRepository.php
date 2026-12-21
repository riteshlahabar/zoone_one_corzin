<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\Place;
use App\Places\NearbyPage;
use App\Repositories\Concerns\FiltersOpenRightNow;
use App\Repositories\Concerns\MatchesSearchWords;
use App\Repositories\Contracts\PlaceRepositoryContract;
use App\Serviceability\AroundPincode;
use App\Support\IstDate;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Collection;

final class PlaceRepository implements PlaceRepositoryContract
{
    use FiltersOpenRightNow;
    use MatchesSearchWords;

    /** What a card or page says about the category (Place::categoryLabel()). */
    private const CATEGORIES = ['category:id,name,slug,is_active', 'subcategory:id,name,parent_id,is_active'];

    /** What a NearbyEntry card reads. */
    private const CARD_COLUMNS = ['id', 'name', 'category_id', 'subcategory_id', 'image_path', 'city', 'pincode', 'lat', 'lng'];

    private const SEARCHED = ['name', 'area', 'city', 'pincode'];

    public function listQuery(): Builder
    {
        return Place::query()->with('weeklyHours')
            ->withAggregate('category as category_name', 'name')
            ->withAggregate('subcategory as subcategory_name', 'name');
    }

    public function find(int $id): ?Place
    {
        return Place::query()->with([...self::CATEGORIES, 'photos', 'weeklyHours'])->find($id);
    }

    public function findListed(int $id): ?Place
    {
        return Place::query()->listed()->with([...self::CATEGORIES, 'photos', 'weeklyHours'])->find($id);
    }

    public function around(AroundPincode $around, array $filters = []): Collection
    {
        return $this->nearestOf($around->narrow($this->cards($filters)), $around)
            ->filter(fn (Place $p): bool => $around->covers($p->pincode, $around->distanceTo($p->lat, $p->lng)))
            ->values();
    }

    public function nearest(AroundPincode $around, array $filters = []): Collection
    {
        return $this->nearestOf($this->cards($filters), $around);
    }

    public function names(array $filters): QueryBuilder
    {
        return $this->matching($filters)->select(['id', 'name'])->selectRaw('0 as is_store')->toBase();
    }

    public function byIds(array $ids): Collection
    {
        return $this->cards([])->whereKey($ids)->get()->toBase();
    }

    public function categoryIds(): array
    {
        return array_map(intval(...), Place::query()->listed()->distinct()->pluck('category_id')->all());
    }

    /** @return Collection<int, Place> */
    private function nearestOf(Builder $query, AroundPincode $around): Collection
    {
        return $around->nearestFirst($query)->limit(NearbyPage::CAP + 1)->get()->toBase();
    }

    /** @param  array{search?: string, open_now?: bool, category_id?: ?int}  $filters */
    private function cards(array $filters): Builder
    {
        return $this->matching($filters)->select(self::CARD_COLUMNS)->with([...self::CATEGORIES, 'weeklyHours']);
    }

    /** @param  array{search?: string, open_now?: bool, category_id?: ?int}  $filters */
    private function matching(array $filters): Builder
    {
        $categoryId = $filters['category_id'] ?? null;
        $search = trim($filters['search'] ?? '');

        return Place::query()
            ->listed()
            ->when($categoryId !== null, fn (Builder $q) => $q->where('category_id', $categoryId))
            ->when($search !== '', fn (Builder $q) => $this->search($q, $search))
            ->when($filters['open_now'] ?? false, fn (Builder $q) => $this->withinWeeklyHours($q, IstDate::now()));
    }

    /** Every word, anywhere. A category's or active subcategory's name finds its places. */
    private function search(Builder $query, string $term): void
    {
        $this->whereEveryWord($query, $term, self::SEARCHED, fn (Builder $any, Closure $match) => $any
            ->orWhereHas('category', fn (Builder $c) => $c->where(fn (Builder $name) => $match($name, 'name')))
            ->orWhereHas('subcategory', fn (Builder $s) => $s->active()->where(fn (Builder $name) => $match($name, 'name'))));
    }
}
