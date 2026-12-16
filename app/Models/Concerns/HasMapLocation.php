<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;

/**
 * A store's place on the map, which it may not have yet: its pincode can be
 * one a seller added, with no location.
 *
 * `sellers.lat`/`lng` are NOT NULL, so "no location" is stored as 0,0 (a
 * point in the Atlantic, never an Indian shop). That stays inside this trait:
 * everywhere else lat and lng read as null, and setting null stores 0.
 */
trait HasMapLocation
{
    protected function lat(): Attribute
    {
        return $this->coordinate();
    }

    protected function lng(): Attribute
    {
        return $this->coordinate();
    }

    public function hasLocation(): bool
    {
        return $this->lat !== null && $this->lng !== null;
    }

    /** What Google Maps is asked for: the pin, or the address when there is none. */
    public function mapQuery(): string
    {
        return $this->hasLocation()
            ? $this->lat.','.$this->lng
            : trim($this->store_name.', '.$this->address_line.', '.$this->city.' '.$this->pincode);
    }

    #[Scope]
    protected function withoutLocation(Builder $query): void
    {
        $query->where('lat', 0)->where('lng', 0);
    }

    /**
     * Stores whose pin sits inside a square of `$km` around a point — the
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

    private function coordinate(): Attribute
    {
        return Attribute::make(
            get: fn (mixed $value): ?string => (float) $value === 0.0 ? null : number_format((float) $value, 7, '.', ''),
            set: fn (mixed $value): mixed => $value === null || $value === '' ? 0 : $value,
        )->withoutObjectCaching();
    }
}
