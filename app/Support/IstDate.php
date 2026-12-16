<?php

declare(strict_types=1);

namespace App\Support;

use Carbon\CarbonImmutable;
use DateTimeInterface;

/**
 * Every date the user sees. Display is Asia/Kolkata, dd-mm-yyyy, and
 * date-time dd-mm-yyyy HH:mm. No screen, export or PDF formats one any
 * other way.
 *
 * On storage: the project rule is UTC, but APP_TIMEZONE is Asia/Kolkata, so
 * what the timestamp columns actually hold is an IST wall-clock reading. This
 * class reads and writes in that same clock rather than pretending otherwise —
 * mixing the two is what lost every evening delivery from its own settlement.
 * Moving storage to real UTC is a migration of its own; until then one clock
 * everywhere beats two that disagree.
 */
final class IstDate
{
    public const TIMEZONE = 'Asia/Kolkata';

    public const DATE = 'd-m-Y';

    public const DATE_TIME = 'd-m-Y H:i';

    /** HTML date inputs only accept ISO, so this is the one exception. */
    public const INPUT_DATE = 'Y-m-d';

    public const INPUT_DATE_TIME = 'Y-m-d\TH:i';

    public static function date(?DateTimeInterface $value): string
    {
        return $value === null
            ? ''
            : CarbonImmutable::instance($value)->setTimezone(self::TIMEZONE)->format(self::DATE);
    }

    public static function dateTime(?DateTimeInterface $value): string
    {
        return $value === null
            ? ''
            : CarbonImmutable::instance($value)->setTimezone(self::TIMEZONE)->format(self::DATE_TIME);
    }

    /**
     * Parse what a user typed (dd-mm-yyyy) into an instant on the IST clock.
     * Falls back to Carbon's own parsing so ISO input from a date picker also works.
     *
     * It is returned in IST rather than converted, because that is the clock
     * the timestamp columns are written in: APP_TIMEZONE is Asia/Kolkata, so
     * `placed_at` and `delivered_at` hold an IST wall-clock reading. Converting
     * here moved every bound back 5½ hours, which is how a "today" filter lost
     * each evening and gained the one before. The conversion belongs here only
     * once the columns genuinely hold UTC.
     */
    public static function parse(?string $value, bool $endOfDay = false): ?CarbonImmutable
    {
        $value = trim((string) $value);

        if ($value === '') {
            return null;
        }

        foreach ([self::DATE_TIME, self::DATE, self::INPUT_DATE_TIME, self::INPUT_DATE] as $format) {
            $parsed = CarbonImmutable::canBeCreatedFromFormat($value, $format)
                ? CarbonImmutable::createFromFormat($format, $value, self::TIMEZONE)
                : null;

            if ($parsed !== null) {
                $isDateOnly = $format === self::DATE || $format === self::INPUT_DATE;

                if ($isDateOnly) {
                    $parsed = $endOfDay ? $parsed->endOfDay() : $parsed->startOfDay();
                }

                return $parsed;
            }
        }

        return CarbonImmutable::parse($value, self::TIMEZONE);
    }

    /**
     * A date from somewhere unchecked, such as a filter in the address bar:
     * read when it is a real date in one of the formats above, and null for
     * anything else instead of an exception.
     */
    public static function tryParse(mixed $value, bool $endOfDay = false): ?CarbonImmutable
    {
        $value = is_string($value) ? trim($value) : '';

        foreach ([self::DATE_TIME, self::DATE, self::INPUT_DATE_TIME, self::INPUT_DATE] as $format) {
            $read = \DateTimeImmutable::createFromFormat('!'.$format, $value);

            // Comparing it back refuses 31-02-2026, which PHP would roll into March.
            if ($read !== false && $read->format($format) === $value) {
                return self::parse($value, $endOfDay);
            }
        }

        return null;
    }

    /**
     * A calendar day for a `date` column, pinned to midnight IST.
     *
     * Kept separate from parse() because a `date` column holds a day and not
     * an instant: it must never carry a time that a later conversion could
     * roll over the boundary. Commission effective_from uses this.
     */
    public static function parseDate(?string $value): ?CarbonImmutable
    {
        $value = trim((string) $value);

        if ($value === '') {
            return null;
        }

        foreach ([self::DATE, self::INPUT_DATE] as $format) {
            if (CarbonImmutable::canBeCreatedFromFormat($value, $format)) {
                return CarbonImmutable::createFromFormat($format, $value, self::TIMEZONE)->startOfDay();
            }
        }

        return CarbonImmutable::parse($value, self::TIMEZONE)->startOfDay();
    }

    /** Value for an <input type="date"> / "datetime-local">, in IST. */
    public static function forInput(?DateTimeInterface $value, bool $withTime = false): string
    {
        if ($value === null) {
            return '';
        }

        return CarbonImmutable::instance($value)
            ->setTimezone(self::TIMEZONE)
            ->format($withTime ? self::INPUT_DATE_TIME : self::INPUT_DATE);
    }

    public static function now(): CarbonImmutable
    {
        return CarbonImmutable::now(self::TIMEZONE);
    }

    public static function today(): CarbonImmutable
    {
        return self::now()->startOfDay();
    }
}
