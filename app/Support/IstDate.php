<?php

declare(strict_types=1);

namespace App\Support;

use Carbon\CarbonImmutable;
use DateTimeInterface;

/**
 * Every date the user sees. Storage is UTC, display is Asia/Kolkata.
 *
 * Display format is dd-mm-yyyy, date-time dd-mm-yyyy HH:mm. No screen,
 * export or PDF formats a date any other way.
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
     * Parse what a user typed (dd-mm-yyyy) into a UTC instant ready for storage.
     * Falls back to Carbon's own parsing so ISO input from a date picker also works.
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

                return $parsed->utc();
            }
        }

        return CarbonImmutable::parse($value, self::TIMEZONE)->utc();
    }

    /**
     * A calendar day for a `date` column, left in IST on purpose.
     *
     * parse() converts to UTC, which is right for an instant and wrong for a
     * day: midnight IST is 18:30 UTC the day before, so a UTC value written to
     * a date column lands a day early. Commission effective_from uses this.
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
