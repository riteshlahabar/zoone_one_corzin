<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use App\Places\GoogleMapsLinks;
use App\Support\StoreAddress;
use Illuminate\Database\Eloquent\Casts\Attribute;

/**
 * A store's place on the map, which it may not have yet: its pincode can be
 * one a seller added, with no location.
 *
 * `sellers.lat`/`lng` are NOT NULL, so "no location" is stored as 0,0 (a
 * point in the Atlantic, never an Indian shop). In PHP lat and lng then read
 * as null, and setting null stores 0. In SQL ask withoutLocation(), never
 * `lat is null`.
 */
trait HasMapLocation
{
    use FindsWithinBox;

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
            : $this->store_name.', '.StoreAddress::forMap($this);
    }

    /** Google Maps directions to the pin, or to the full address when there is none. */
    public function directionsUrl(): string
    {
        return $this->hasLocation()
            ? GoogleMapsLinks::directions((float) $this->lat, (float) $this->lng)
            : GoogleMapsLinks::directionsTo($this->mapQuery());
    }

    private function coordinate(): Attribute
    {
        return Attribute::make(
            get: fn (mixed $value): ?string => (float) $value === 0.0 ? null : number_format((float) $value, 7, '.', ''),
            set: fn (mixed $value): mixed => $value === null || $value === '' ? 0 : $value,
        )->withoutObjectCaching();
    }
}
