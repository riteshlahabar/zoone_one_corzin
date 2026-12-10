<?php

declare(strict_types=1);

namespace App\Actions\Seller\Data\Concerns;

/**
 * An <input type="time"> posts HH:mm; the `time` columns and their defaults hold
 * HH:mm:ss, and TradingHours compares them as plain strings. A short
 * value therefore closes a store a minute early, because "21:00:00" <= "21:00"
 * is false. Every Data object writing a wall-clock time normalises the
 * same way from one place.
 */
trait NormalisesWallClock
{
    protected static function wallClock(mixed $value): string
    {
        $value = trim((string) $value);

        return preg_match('/^\d{2}:\d{2}$/', $value) === 1 ? $value.':00' : $value;
    }
}
