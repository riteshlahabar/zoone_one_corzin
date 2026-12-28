<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\PincodeCentroid;
use App\Repositories\Concerns\MatchesSalesCoverage;
use App\Repositories\Contracts\PincodeRepositoryContract;
use App\Support\LikePattern;
use App\Support\Pincode;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Centroid lookups. One indexed read per request at most — the resolved point
 * is passed around as floats rather than re-fetched per row, because a
 * provider list would otherwise resolve the same pincode once per card.
 */
final class PincodeRepository implements PincodeRepositoryContract
{
    use MatchesSalesCoverage;

    public function centroid(string $pincode): ?PincodeCentroid
    {
        $pincode = Pincode::normalise($pincode);

        // Refused before it reaches the database: the primary key is char(6)
        // and anything else is a typo, not a miss.
        if (! Pincode::isValid($pincode)) {
            return null;
        }

        return PincodeCentroid::query()->find($pincode);
    }

    public function located(string $pincode): ?PincodeCentroid
    {
        $row = $this->centroid($pincode);

        return $row?->hasLocation() ? $row : null;
    }

    public function locatedAmong(array $pincodes): array
    {
        return $pincodes === [] ? [] : PincodeCentroid::query()->whereKey($pincodes)
            ->whereNotNull('lat')->whereNotNull('lng')->get()->keyBy('pincode')->all();
    }

    /** @return Collection<int, PincodeCentroid> */
    public function suggest(string $term, int $limit = 8): Collection
    {
        // Bounded before anything else: the term is whatever was typed into
        // the header box, and no city name in the table is longer than 80.
        $term = mb_substr(trim($term), 0, 80);

        if ($term === '') {
            return new Collection;
        }

        // Escaped wildcards: not an injection — the term is a bound value, never interpolated
        // SQL — but a typed `%` would otherwise match every row and the
        // picker would offer a list unrelated to what was typed.
        $prefix = LikePattern::startsWith($term);

        return PincodeCentroid::query()
            ->where(function ($query) use ($prefix): void {
                // Both are prefix matches, so the index is used and a search
                // for "411" does not scan the whole table.
                $query->where('pincode', 'like', $prefix)
                    ->orWhere('city', 'like', $prefix);
            })
            ->orderBy('city')
            ->orderBy('pincode')
            ->limit($limit)
            ->get();
    }

    public function nearest(float $lat, float $lng): ?PincodeCentroid
    {
        // A bounding box narrows the candidates (and leaves out pincodes with
        // no location); the exact order is then worked out in PHP, so no raw
        // SQL is needed.
        $box = 0.25;

        return PincodeCentroid::query()
            ->whereBetween('lat', [$lat - $box, $lat + $box])
            ->whereBetween('lng', [$lng - $box, $lng + $box])
            ->get()
            ->sortBy(fn (PincodeCentroid $row): float => (($row->lat - $lat) ** 2) + ((($row->lng - $lng) * cos(deg2rad($lat))) ** 2))
            ->first();
    }

    public function count(): int
    {
        return PincodeCentroid::query()->count();
    }

    /**
     * Every pincode with how many approved stores sell to it. The count is a
     * correlated subquery of builder calls; `count(*)` is a constant
     * expression, the same one Eloquent's own withCount() emits.
     */
    public function listQuery(): Builder
    {
        return PincodeCentroid::query()
            ->select('pincodes.*')
            ->selectSub($this->approvedSellersCoveringPincodeRow()->selectRaw('count(*)'), 'sellers_count');
    }

    public function onlyWithSellers(Builder $query): void
    {
        $query->whereExists($this->approvedSellersCoveringPincodeRow());
    }

    public function onlyLocated(Builder $query, bool $located): void
    {
        $located
            ? $query->whereNotNull('pincodes.lat')->whereNotNull('pincodes.lng')
            : $query->where(fn (Builder $q) => $q->whereNull('pincodes.lat')->orWhereNull('pincodes.lng'));
    }

    public function states(): array
    {
        return PincodeCentroid::query()->distinct()->orderBy('state')->pluck('state')->all();
    }

    public function cityExists(string $state, string $city): bool
    {
        return PincodeCentroid::query()->where('state', $state)->where('city', $city)->exists();
    }

    public function citiesOfStates(array $states): array
    {
        if ($states === []) {
            return [];
        }

        $cities = [];

        // Distinct (state, city) pairs, read from the (state, city) index.
        PincodeCentroid::query()
            ->select(['state', 'city'])
            ->distinct()
            ->whereIn('state', $states)
            ->orderBy('state')
            ->orderBy('city')
            ->toBase()
            ->get()
            ->each(function (object $row) use (&$cities): void {
                $cities[(string) $row->state][] = (string) $row->city;
            });

        return $cities;
    }

    public function pincodesOfCities(array $cities): array
    {
        if ($cities === []) {
            return [];
        }

        return PincodeCentroid::query()
            ->select(['state', 'city', 'pincode'])
            ->where(function (Builder $any) use ($cities): void {
                foreach ($cities as ['state' => $state, 'city' => $city]) {
                    $any->orWhere(fn (Builder $one) => $one->where('state', $state)->where('city', $city));
                }
            })
            ->orderBy('state')
            ->orderBy('city')
            ->orderBy('pincode')
            ->toBase()
            ->get()
            ->map(fn (object $row): array => [
                'state' => (string) $row->state, 'city' => (string) $row->city, 'pincode' => (string) $row->pincode,
            ])
            ->all();
    }

    public function placesOf(array $pincodes): array
    {
        if ($pincodes === []) {
            return [];
        }

        $places = [];

        foreach (PincodeCentroid::query()->whereIn('pincode', $pincodes)->toBase()->get(['pincode', 'state', 'city']) as $row) {
            $places[(string) $row->pincode] = ['state' => (string) $row->state, 'city' => (string) $row->city];
        }

        return $places;
    }
}
