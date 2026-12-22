<?php

declare(strict_types=1);

namespace App\Support;

use Carbon\CarbonImmutable;
use Carbon\Exceptions\InvalidFormatException;
use DateTimeInterface;

/**
 * Every date and clock time the user sees. Display is Asia/Kolkata:
 * dd/mm/yyyy, dd/mm/yyyy hh:mm AM/PM and hh:mm AM/PM. No screen, export or
 * PDF formats one any other way.
 *
 * The display formats are for people only. A key, a URL, an HTML input or a
 * column uses Y-m-d and H:i, and a filename cannot hold the slash.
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

    public const DATE = 'd/m/Y';

    public const DATE_TIME = 'd/m/Y h:i A';

    public const TIME = 'h:i A';

    /** HTML date inputs only accept ISO, so this is the one exception. */
    public const INPUT_DATE = 'Y-m-d';

    public const INPUT_DATE_TIME = 'Y-m-d\TH:i';

    public static function date(?DateTimeInterface $value): string
    {
        return self::shown($value, self::DATE);
    }

    public static function dateTime(?DateTimeInterface $value): string
    {
        return self::shown($value, self::DATE_TIME);
    }

    /**
     * "02:30 PM", from a moment or from a wall-clock value such as the "14:30"
     * of an input or the "14:30:00" of a `time` column. Blank when there is none.
     */
    public static function time(DateTimeInterface|string|null $value): string
    {
        if (is_string($value)) {
            $clock = IstDateReader::clock($value);
            $value = $clock === null ? null : self::today()->setTimeFromTimeString($clock);
        }

        return self::shown($value, self::TIME);
    }

    /**
     * Parse what a user typed (dd/mm/yyyy, day first; see IstDateReader) into
     * an instant on the IST clock. ISO input from a date picker also works.
     *
     * It is returned in IST rather than converted, because that is the clock
     * the timestamp columns are written in: APP_TIMEZONE is Asia/Kolkata, so
     * `placed_at` and `delivered_at` hold an IST wall-clock reading. Converting
     * here moved every bound back 5½ hours, which is how a "today" filter lost
     * each evening and gained the one before. The conversion belongs here only
     * once the columns genuinely hold UTC.
     *
     * @throws InvalidFormatException for anything that is not a real date
     */
    public static function parse(?string $value, bool $endOfDay = false): ?CarbonImmutable
    {
        $value = trim((string) $value);

        if ($value === '') {
            return null;
        }

        return IstDateReader::read($value, $endOfDay) ?? self::parseIso($value);
    }

    /**
     * A date from somewhere unchecked, such as a filter in the address bar:
     * read when it is a real date in one of the formats above, and null for
     * anything else instead of an exception.
     */
    public static function tryParse(mixed $value, bool $endOfDay = false): ?CarbonImmutable
    {
        return is_string($value) ? IstDateReader::read($value, $endOfDay) : null;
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
        return self::parse($value)?->startOfDay();
    }

    /** Value for an <input type="date"> / "datetime-local">, in IST. */
    public static function forInput(?DateTimeInterface $value, bool $withTime = false): string
    {
        return self::shown($value, $withTime ? self::INPUT_DATE_TIME : self::INPUT_DATE);
    }

    public static function now(): CarbonImmutable
    {
        return CarbonImmutable::now(self::TIMEZONE);
    }

    public static function today(): CarbonImmutable
    {
        return self::now()->startOfDay();
    }

    private static function shown(?DateTimeInterface $value, string $format): string
    {
        return $value === null
            ? ''
            : CarbonImmutable::instance($value)->setTimezone(self::TIMEZONE)->format($format);
    }

    /**
     * An ISO moment that names its own offset. Nothing else is guessed at:
     * PHP reads 05/06/2026 month first.
     */
    private static function parseIso(string $value): CarbonImmutable
    {
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})T/', $value, $part) === 1 && checkdate((int) $part[2], (int) $part[3], (int) $part[1])) {
            return CarbonImmutable::parse($value, self::TIMEZONE);
        }

        throw new InvalidFormatException("\"{$value}\" is not a date as dd/mm/yyyy.");
    }
}
