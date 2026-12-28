<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;

/** For a table with `lat` and `lng` columns, where 0,0 means no map location. */
trait FindsWithinBox
{
    /**
     * Rows whose pin sits inside a square of `$km` around a point — the
     * nearby map's SQL half; Haversine trims the corners in PHP. A degree of
     * longitude shrinks with cos(latitude), so that span is widened. The square
     * is 1% larger than the circle: the length of a degree is rounded, and a
     * row at the very edge must reach Haversine.
     */
    #[Scope]
    protected function withinBox(Builder $query, float $lat, float $lng, float $km): void
    {
        $km *= 1.01;
        $latDelta = $km / 111.32;
        $cos = max(cos(deg2rad($lat)), 0.01); // floor: a bad row never divides by ~0
        $lngDelta = $km / (111.32 * $cos);

        $query->whereBetween('lat', [$lat - $latDelta, $lat + $latDelta])
            ->whereBetween('lng', [$lng - $lngDelta, $lng + $lngDelta]);
    }

    #[Scope]
    protected function withoutLocation(Builder $query): void
    {
        $query->where('lat', 0)->where('lng', 0);
    }
}
