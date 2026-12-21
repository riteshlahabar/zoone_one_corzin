<?php

declare(strict_types=1);

namespace App\Serviceability;

use App\Models\PincodeCentroid;
use Illuminate\Database\Eloquent\Builder;

/**
 * "Near this pincode", the one rule for stores and admin places alike:
 * everything in the pincode itself, plus everything within `$km` of its
 * centre. A pincode with no map location is matched exactly, with no distance.
 *
 * Two steps, so no raw SQL is needed: narrow() filters in SQL with a square,
 * covers() trims its corners in PHP.
 */
final class AroundPincode
{
    public function __construct(
        public readonly string $pincode,
        private readonly ?PincodeCentroid $centre,
        private readonly float $km,
    ) {}

    /** For a model with a `pincode` column and the withinBox() scope. */
    public function narrow(Builder $query): Builder
    {
        return $query->where(function (Builder $near): void {
            $near->where('pincode', $this->pincode);

            if ($this->centre !== null) {
                $near->orWhere(fn (Builder $box) => $box->withinBox((float) $this->centre->lat, (float) $this->centre->lng, $this->km));
            }
        });
    }

    /** From the pincode's centre to a pin; null when either has no location. */
    public function distanceTo(string|float|null $lat, string|float|null $lng): ?float
    {
        return $this->centre === null || $lat === null || $lng === null
            ? null
            : Haversine::kilometres((float) $this->centre->lat, (float) $this->centre->lng, (float) $lat, (float) $lng);
    }

    public function covers(?string $pincode, ?float $distanceKm): bool
    {
        return $this->isAt($pincode) || ($distanceKm !== null && $distanceKm <= $this->km);
    }

    public function isAt(?string $pincode): bool
    {
        return $pincode === $this->pincode;
    }

    /**
     * Sort key: the pincode's own first, then the nearest, then by name.
     *
     * @return array{0: int, 1: float, 2: string}
     */
    public function rank(?string $pincode, ?float $distanceKm, string $name): array
    {
        return [$this->isAt($pincode) ? 0 : 1, $distanceKm ?? INF, mb_strtolower($name)];
    }
}
