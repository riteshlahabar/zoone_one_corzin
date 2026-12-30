<?php

declare(strict_types=1);

namespace App\Pump;

use App\Places\NearbyPage;

/** One page of the list of petrol pumps, and the areas it can be narrowed to. */
final readonly class PumpPage
{
    /**
     * @param  NearbyPage<PumpStation>  $found
     * @param  list<string>  $areas  of every pump in reach, whatever else is filtered
     */
    public function __construct(
        public NearbyPage $found,
        public array $areas,
    ) {}
}
