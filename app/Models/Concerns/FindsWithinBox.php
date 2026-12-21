<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;

/** For a table with `lat` and `lng` columns. */
trait FindsWithinBox
{
    /**
     * Rows whose pin sits inside a square of `$km` around a point — the
     * nearby map's SQL half; Haversine trims the corners in PHP. A degree of
     * longitude shrinks with cos(latitude), so that span is widened.
     */
    #[Scope]
    protected function withinBox(Builder $query, float $lat, float $lng, float $km): void
    {
        $latDelta = $km / 111.32;
        $cos = max(cos(deg2rad($lat)), 0.01); // floor: a bad row never divides by ~0
        $lngDelta = $km / (111.32 * $cos);

        $query->whereBetween('lat', [$lat - $latDelta, $lat + $latDelta])
            ->whereBetween('lng', [$lng - $lngDelta, $lng + $lngDelta]);
    }
}
