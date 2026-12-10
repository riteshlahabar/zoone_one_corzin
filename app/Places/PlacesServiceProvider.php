<?php

declare(strict_types=1);

namespace App\Places;

use App\Places\Contracts\NearbyPlacesSource;
use App\Places\Overpass\OsmElementNormaliser;
use App\Places\Overpass\OverpassClient;
use App\Places\Overpass\OverpassPlacesSource;
use App\Places\Overpass\OverpassQuery;
use Illuminate\Cache\RateLimiter;
use Illuminate\Contracts\Cache\Repository as Cache;
use Illuminate\Http\Client\Factory as Http;
use Illuminate\Support\ServiceProvider;

/**
 * Binds NearbyPlacesSource to the Overpass implementation, reading
 * config/places.php. The only file that names the Overpass classes.
 */
final class PlacesServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(NearbyPlacesSource::class, function ($app): NearbyPlacesSource {
            $config = (array) config('places');
            $timeout = (int) ($config['overpass']['timeout'] ?? 10);

            return new OverpassPlacesSource(
                new OverpassClient(
                    $app->make(Http::class),
                    (string) $config['overpass']['endpoint'],
                    $timeout,
                    (string) $config['overpass']['user_agent'],
                ),
                new OverpassQuery($timeout, (int) ($config['overpass']['max_results'] ?? 60)),
                new OsmElementNormaliser,
                $app->make(Cache::class),
                $app->make(RateLimiter::class),
                (int) ($config['cache_hours'] ?? 24) * 3600,
                (int) ($config['lookups_per_minute'] ?? 20),
            );
        });
    }
}
