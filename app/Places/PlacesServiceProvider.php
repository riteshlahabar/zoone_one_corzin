<?php

declare(strict_types=1);

namespace App\Places;

use App\Places\Contracts\NearbyPlacesSource;
use App\Places\Google\GooglePlaceMapper;
use App\Places\Google\GooglePlacesClient;
use App\Places\Google\GooglePlacesSource;
use Illuminate\Cache\RateLimiter;
use Illuminate\Http\Client\Factory as Http;
use Illuminate\Support\ServiceProvider;

/**
 * Binds NearbyPlacesSource from config/places.php: Google when a key is set,
 * otherwise the stand-in that sends nothing. The only file outside
 * App\Places\Google that names its classes.
 */
final class PlacesServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(NearbyPlacesSource::class, function ($app): NearbyPlacesSource {
            $key = trim((string) config('places.google.key'));

            if ($key === '') {
                return new UnconfiguredPlacesSource;
            }

            return new GooglePlacesSource(
                new GooglePlacesClient($app->make(Http::class), $key, (int) config('places.google.timeout', 6)),
                new GooglePlaceMapper,
                $app->make(RateLimiter::class),
                (int) config('places.google.max_results', 20),
                (int) config('places.lookups_per_minute', 20),
            );
        });
    }
}
