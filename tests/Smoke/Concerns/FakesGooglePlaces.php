<?php

declare(strict_types=1);

namespace Tests\Smoke\Concerns;

use App\Models\PincodeCentroid;
use App\Support\CustomerLocation;
use Illuminate\Support\Facades\Http;

/** A made-up key, a pincode in Pune and Google replies that never leave the machine. */
trait FakesGooglePlaces
{
    protected const KEY = 'test-key-must-never-be-shown';

    protected const LAT = 18.5204;

    protected const LNG = 73.8567;

    protected function setUpGooglePlaces(): void
    {
        Http::preventStrayRequests();
        config(['places.google.key' => self::KEY]);
        PincodeCentroid::query()->create(['pincode' => '411001', 'lat' => self::LAT, 'lng' => self::LNG, 'city' => 'Pune', 'state' => 'Maharashtra']);
    }

    protected function choosePune(): void
    {
        app(CustomerLocation::class)->set('411001');
    }

    /** @param list<array<string, mixed>> $places */
    protected function fakeSearch(array $places): void
    {
        Http::fake(['places.googleapis.com/v1/places:searchNearby' => Http::response($places === [] ? '{}' : ['places' => $places])]);
    }

    /**
     * @param  array<string, mixed>  $extra
     * @return array<string, mixed>
     */
    protected function googlePlace(string $id, string $name, array $extra = []): array
    {
        return $extra + [
            'id' => $id,
            'displayName' => ['text' => $name],
            'location' => ['latitude' => self::LAT, 'longitude' => self::LNG],
            'primaryType' => 'hospital',
            'types' => ['hospital', 'point_of_interest'],
            'businessStatus' => 'OPERATIONAL',
        ];
    }
}
