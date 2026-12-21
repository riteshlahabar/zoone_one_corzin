<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\Place;
use App\Repositories\Contracts\PlaceRepositoryContract;
use App\Serviceability\AroundPincode;
use App\Support\LikePattern;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

final class PlaceRepository implements PlaceRepositoryContract
{
    /** What a card or page says about the category (Place::categoryLabel()). */
    private const CATEGORIES = ['category:id,name,slug,is_active', 'subcategory:id,name,parent_id,is_active'];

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

    public function around(AroundPincode $around, ?int $categoryId = null, string $search = ''): Collection
    {
        $query = Place::query()
            ->listed()
            ->with([...self::CATEGORIES, 'weeklyHours'])
            ->when($categoryId !== null, fn (Builder $q) => $q->where('category_id', $categoryId))
            ->when(trim($search) !== '', fn (Builder $q) => $this->search($q, trim($search)));

        return $this->inside($around, $query)->values()->toBase();
    }

    public function categoryIds(?AroundPincode $around): array
    {
        $places = $around === null
            ? Place::query()->listed()->distinct()->get(['category_id'])
            : $this->inside($around, Place::query()->listed()->select(['id', 'category_id', 'pincode', 'lat', 'lng']));

        return $places->map(fn (Place $p): int => (int) $p->category_id)->unique()->values()->all();
    }

    /** @return Collection<int, Place> */
    private function inside(AroundPincode $around, Builder $query): Collection
    {
        return $around->narrow($query)->get()
            ->filter(fn (Place $p): bool => $around->covers($p->pincode, $around->distanceTo($p->lat, $p->lng)));
    }

    /** Bound LIKE, wildcards escaped. A category's or active subcategory's name finds its places. */
    private function search(Builder $query, string $term): void
    {
        $query->where(function (Builder $q) use ($term): void {
            foreach (self::SEARCHED as $column) {
                $q->orWhere($column, 'like', LikePattern::contains($term));
            }

            $q->orWhereHas('category', fn (Builder $c) => $c->where('name', 'like', LikePattern::contains($term)))
                ->orWhereHas('subcategory', fn (Builder $s) => $s->active()->where('name', 'like', LikePattern::contains($term)));
        });
    }
}
