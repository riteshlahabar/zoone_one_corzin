<?php

declare(strict_types=1);

namespace App\Pump;

/** One petrol pump while the list is put together: only what it is filtered and ordered by. */
final readonly class PumpSpot
{
    public function __construct(
        public int $id,
        public bool $isStore,
        public string $name,
        public string $area,
        public ?float $distanceKm = null,
    ) {}

    /** A store and a place can share an id. */
    public function key(): string
    {
        return self::keyOf($this->isStore, $this->id);
    }

    public static function keyOf(bool $isStore, int $id): string
    {
        return ($isStore ? 'store-' : 'place-').$id;
    }

    public function isIn(string $area): bool
    {
        return mb_strtolower($this->area) === mb_strtolower($area);
    }
}
