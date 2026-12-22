<?php

declare(strict_types=1);

namespace App\Support;

/**
 * One weekday of opening hours, as TradingHours reads it. Implemented by the
 * hours rows of a store and of a nearby place.
 *
 * @property int $weekday ISO weekday, 1 = Monday
 * @property ?string $opens_at IST wall clock, HH:mm:ss
 * @property ?string $closes_at IST wall clock, HH:mm:ss
 * @property bool $is_closed
 */
interface OpeningDay
{
    /** Opens in the evening and closes after midnight. */
    public function isOvernight(): bool;

    /** "09:00 AM – 09:00 PM", or "Closed". */
    public function label(): string;
}
