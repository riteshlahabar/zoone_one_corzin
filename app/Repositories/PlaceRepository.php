<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\Place;
use App\Places\PlaceType;
use App\Repositories\Contracts\PlaceRepositoryContract;
use App\Serviceability\AroundPincode;
use App\Support\LikePattern;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

final class PlaceRepository implements PlaceRepositoryContract
{
    private const SEARCHED = ['name', 'sub_type', 'area', 'city', 'pincode'];

    public function listQuery(): Builder
    {
        return Place::query()->with('weeklyHours');
    }

    public function find(int $id): ?Place
    {
        return Place::query()->with(['photos', 'weeklyHours'])->find($id);
    }

    public function findActive(int $id): ?Place
    {
        return Place::query()->where('is_active', true)->with(['photos', 'weeklyHours'])->find($id);
    }

    public function around(AroundPincode $around, ?PlaceType $type = null, string $search = ''): Collection
    {
        $query = Place::query()
            ->where('is_active', true)
            ->with('weeklyHours')
            ->when($type !== null, fn (Builder $q) => $q->where('type', $type->value))
            ->when(trim($search) !== '', fn (Builder $q) => $this->search($q, trim($search)));

        return $around->narrow($query)->get()
            ->filter(fn (Place $p): bool => $around->covers($p->pincode, $around->distanceTo($p->lat, $p->lng)))
            ->values()
            ->toBase();
    }

    /** Bound LIKE, wildcards escaped. A place type's own name finds its places. */
    private function search(Builder $query, string $term): void
    {
        $query->where(function (Builder $q) use ($term): void {
            foreach (self::SEARCHED as $column) {
                $q->orWhere($column, 'like', LikePattern::contains($term));
            }

            $q->orWhereIn('type', PlaceType::valuesMatching($term));
        });
    }
}
