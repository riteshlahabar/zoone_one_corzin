<?php

declare(strict_types=1);

namespace App\Booking;

/** A wall-clock time as "09:30" and as minutes since midnight. */
final class ClockTime
{
    public const DAY = 1440;

    public static function isValid(mixed $time): bool
    {
        return is_string($time) && preg_match('/^([01]\d|2[0-3]):[0-5]\d$/D', $time) === 1;
    }

    public static function minutes(string $time): int
    {
        return (int) substr($time, 0, 2) * 60 + (int) substr($time, 3, 2);
    }

    public static function of(int $minutes): string
    {
        return sprintf('%02d:%02d', intdiv($minutes, 60), $minutes % 60);
    }
}
