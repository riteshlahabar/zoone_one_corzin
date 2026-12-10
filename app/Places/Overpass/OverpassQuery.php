<?php

declare(strict_types=1);

namespace App\Places\Overpass;

use App\Places\OsmPlace;
use App\Places\PlaceType;
use InvalidArgumentException;

/**
 * Builds Overpass QL. Every piece of a query is either a PlaceType constant,
 * a number formatted here, or an OSM type checked against a whitelist —
 * nothing a visitor typed is ever concatenated in.
 */
final class OverpassQuery
{
    public function __construct(
        private readonly int $timeoutSeconds,
        private readonly int $maxResults,
    ) {}

    /** Elements of the given types (all types when empty) within a radius of a point. */
    public function around(?PlaceType $type, float $lat, float $lng, int $radiusMetres): string
    {
        $types = $type === null ? PlaceType::cases() : [$type];
        $around = sprintf('(around:%d,%.5F,%.5F)', max(1, $radiusMetres), $lat, $lng);
        $lines = [];

        foreach ($types as $placeType) {
            [$key, $values] = $placeType->tag();
            $lines[] = sprintf('nwr["%s"~"^(%s)$"]%s;', $key, implode('|', $values), $around);
        }

        return $this->header().'('.implode('', $lines).');out center '.$this->maxResults.';';
    }

    /** One element by type and id. */
    public function byId(string $osmType, int $osmId): string
    {
        if (! in_array($osmType, OsmPlace::OSM_TYPES, true) || $osmId < 1) {
            throw new InvalidArgumentException('Unknown OSM element.');
        }

        return $this->header().sprintf('%s(%d);out center 1;', $osmType, $osmId);
    }

    private function header(): string
    {
        return sprintf('[out:json][timeout:%d];', max(1, $this->timeoutSeconds));
    }
}
