<?php

declare(strict_types=1);

namespace App\Serviceability;

use App\Models\PincodeCentroid;
use App\Support\MapPoint;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * "Near a customer at this pincode", the one rule for stores and admin places
 * alike: what is really within `$km` of the point distances are measured from.
 * That point is their GPS position when they gave it, else the pincode's centre.
 *
 * A row without a map location cannot be measured. It counts only in the
 * customer's own pincode, without a distance. So does every row when there is
 * no point to measure from.
 *
 * narrow() filters in SQL with a square, covers() trims its corners in PHP.
 * nearestFirst() orders in SQL, so a query can stop after the nearest few.
 */
final class AroundPincode
{
    /** @param  MapPoint|PincodeCentroid|null  $from  a PincodeCentroid must have a location */
    public function __construct(
        public readonly string $pincode,
        private readonly MapPoint|PincodeCentroid|null $from,
        private readonly float $km,
    ) {}

    /** For a model with a `pincode` column and the FindsWithinBox scopes. */
    public function narrow(Builder $query): Builder
    {
        if ($this->from === null) {
            return $query->where('pincode', $this->pincode);
        }

        return $query->where(fn (Builder $near) => $near
            ->where(fn (Builder $box) => $box->withinBox((float) $this->from->lat, (float) $this->from->lng, $this->km))
            ->orWhere(fn (Builder $unplaced) => $unplaced->where('pincode', $this->pincode)->withoutLocation()));
    }

    /** Whether there is a point to measure from. */
    public function isMeasured(): bool
    {
        return $this->from !== null;
    }

    /**
     * rank() for SQL, near enough to pick which rows to load: those of the
     * pincode that have no map location, then the nearest on a flat map, then
     * the others without one. Sort the loaded rows by rank().
     */
    public function nearestFirst(Builder $query): Builder
    {
        $query->reorder()->orderByRaw('case when lat = 0 and lng = 0 then case when pincode = ? then 0 else 2 end else 1 end', [$this->pincode]);

        if ($this->from !== null) {
            $lat = (float) $this->from->lat;
            $lng = (float) $this->from->lng;

            // A degree of longitude shrinks with cos(latitude).
            $query->orderByRaw('(lat - ?) * (lat - ?) + (lng - ?) * (lng - ?) * ?', [$lat, $lat, $lng, $lng, cos(deg2rad($lat)) ** 2]);
        }

        return $query->orderBy('id');
    }

    /** From the point measured from to a pin; null when either has no location. */
    public function distanceTo(string|float|null $lat, string|float|null $lng): ?float
    {
        return $this->from === null || $lat === null || $lng === null
            ? null
            : Haversine::kilometres((float) $this->from->lat, (float) $this->from->lng, (float) $lat, (float) $lng);
    }

    /** @param  ?float  $distanceKm  what distanceTo() said; null when it cannot be measured */
    public function covers(?string $pincode, ?float $distanceKm): bool
    {
        return $distanceKm === null ? $this->isAt($pincode) : $distanceKm <= $this->km;
    }

    public function isAt(?string $pincode): bool
    {
        return $pincode === $this->pincode;
    }

    /**
     * Whether rows that covers() let through are an answer to "within this
     * distance". Only a measured one is, wherever distances can be measured.
     *
     * @param  Collection<int, covariant object>  $rows  each with a `distanceKm`
     */
    public function foundIn(Collection $rows): bool
    {
        return $rows->contains(fn (object $row): bool => ! $this->isMeasured() || $row->distanceKm !== null);
    }

    /**
     * Sort key: within the distance, nearest first; then those of the pincode
     * without a map location; then the nearest further away; then the rest.
     *
     * @return array{0: int, 1: float, 2: string}
     */
    public function rank(?string $pincode, ?float $distanceKm, string $name): array
    {
        $group = match (true) {
            $distanceKm !== null => $distanceKm <= $this->km ? 0 : 2,
            default => $this->isAt($pincode) ? 1 : 3,
        };

        return [$group, $distanceKm ?? 0.0, mb_strtolower($name)];
    }
}
