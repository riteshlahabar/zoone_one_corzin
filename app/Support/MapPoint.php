<?php

declare(strict_types=1);

namespace App\Support;

/**
 * A point to measure distances from, when it is not the centre of a pincode:
 * where the customer really is, or a place itself.
 */
final readonly class MapPoint
{
    /** About 11 metres: enough for a distance, and no finer than one needs. */
    private const DECIMALS = 4;

    /** A position less exact than this can put a place in the wrong 2 km list. */
    private const ROUGH_FROM_METRES = 500;

    /** @param  ?int  $accuracy  how far off it may be, in metres; null when not known */
    public function __construct(
        public float $lat,
        public float $lng,
        public ?int $accuracy = null,
    ) {}

    /**
     * What a browser sent as its GPS position, checked and rounded; null when
     * it is not a point in India. Anyone can send anything here.
     */
    public static function reported(mixed $lat, mixed $lng, mixed $accuracy = null): ?self
    {
        if (! self::isBetween($lat, PincodeDirectory::LAT) || ! self::isBetween($lng, PincodeDirectory::LNG)) {
            return null;
        }

        return new self(
            round((float) $lat, self::DECIMALS),
            round((float) $lng, self::DECIMALS),
            self::isBetween($accuracy, [0, 1_000_000]) ? (int) round((float) $accuracy) : null,
        );
    }

    /** "1.2 km" when the position is poor enough to tell the customer, else null. */
    public function roughBy(): ?string
    {
        return $this->accuracy === null || $this->accuracy <= self::ROUGH_FROM_METRES
            ? null
            : DistanceLabel::for($this->accuracy / 1000);
    }

    /** @param  array{0: int|float, 1: int|float}  $range */
    private static function isBetween(mixed $value, array $range): bool
    {
        // NAN is in no range: every comparison with it is false.
        return is_numeric($value) && (float) $value >= $range[0] && (float) $value <= $range[1];
    }
}
