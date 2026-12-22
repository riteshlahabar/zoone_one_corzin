<?php

declare(strict_types=1);

namespace App\Support;

use Carbon\CarbonImmutable;

/**
 * Reads dates and clock times a person or a file wrote. The day always comes
 * first, never the month: 05/06/2026 is 5 June. Read are dd/mm/yyyy, the older
 * dd-mm-yyyy of earlier exports, and ISO from date inputs; the time may be on
 * a 12-hour or a 24-hour clock. A day that does not exist is refused, where
 * PHP would roll 31/02/2026 into March.
 */
final class IstDateReader
{
    private const DAY_FIRST = '/^(?<d>\d{1,2})([\/-])(?<m>\d{1,2})\2(?<y>\d{4})(?:\s+(?<time>\S.*))?$/D';

    private const ISO = '/^(?<y>\d{4})-(?<m>\d{2})-(?<d>\d{2})(?:[T ](?<time>\S.*))?$/D';

    private const CLOCK = '/^(?<h>\d{1,2}):(?<i>[0-5]\d)(?::(?<s>[0-5]\d))?\s*(?<half>[ap]m)?$/Di';

    /** The moment on the IST clock, or null when it is not a real date and time. */
    public static function read(string $value, bool $endOfDay = false): ?CarbonImmutable
    {
        $value = trim($value);

        if (preg_match(self::DAY_FIRST, $value, $part) !== 1 && preg_match(self::ISO, $value, $part) !== 1) {
            return null;
        }

        [$year, $month, $day] = [(int) $part['y'], (int) $part['m'], (int) $part['d']];

        if (! checkdate($month, $day, $year)) {
            return null;
        }

        $date = CarbonImmutable::create($year, $month, $day, 0, 0, 0, IstDate::TIMEZONE);

        if (! isset($part['time'])) {
            return $endOfDay ? $date->endOfDay() : $date;
        }

        $clock = self::clock($part['time']);

        return $clock === null ? null : $date->setTimeFromTimeString($clock);
    }

    /** "2:30 PM", "02:30 pm", "14:30" or "14:30:00" as "14:30:00"; null for anything else. */
    public static function clock(string $value): ?string
    {
        if (preg_match(self::CLOCK, trim($value), $part) !== 1) {
            return null;
        }

        $hour = (int) $part['h'];
        $half = strtolower($part['half'] ?? '');

        if ($half === '' ? $hour > 23 : ($hour < 1 || $hour > 12)) {
            return null;
        }

        if ($half !== '') {
            $hour = $hour % 12 + ($half === 'pm' ? 12 : 0);
        }

        return sprintf('%02d:%s:%s', $hour, $part['i'], ($part['s'] ?? '') ?: '00');
    }
}
