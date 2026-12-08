<?php

declare(strict_types=1);

namespace App\Booking;

use Carbon\CarbonImmutable;
use DateTimeInterface;

/**
 * Converts an instant to the zone the database columns are written in.
 *
 * Eloquent formats a Carbon without converting its zone, and reads a column
 * back in config('app.timezone'). Writing or binding an instant in any other
 * zone shifts it on the way back, so every booking time goes through here.
 */
final class StoredTime
{
    public static function of(DateTimeInterface $instant): CarbonImmutable
    {
        return CarbonImmutable::instance($instant)->setTimezone((string) config('app.timezone'));
    }

    public static function now(): CarbonImmutable
    {
        return self::of(CarbonImmutable::now());
    }
}
