<?php

declare(strict_types=1);

namespace App\Places;

use Carbon\CarbonInterface;

/**
 * "Is it open now?" for an OSM `opening_hours` value — only the simple forms.
 *
 * Understood: `24/7`; rules separated by `;`, each an optional day part
 * (`Mo-Fr`, `Sa,Su`, `Mo-Sa,Su`) and one or more same-day time ranges
 * (`09:00-13:00,17:00-21:00`) or `off`/`closed`. Later rules override
 * earlier ones for the days they name, as in the OSM spec.
 *
 * Anything else — public holidays, months, weeks, sunrise, overnight ranges,
 * comments — gives null: unknown, so the card shows no status and "Open now"
 * leaves it out rather than guessing. Times are read in Asia/Kolkata.
 */
final class OpeningHours
{
    private const DAYS = ['Mo' => 1, 'Tu' => 2, 'We' => 3, 'Th' => 4, 'Fr' => 5, 'Sa' => 6, 'Su' => 7];

    /** True open, false closed, null when the value is not simple enough to read. */
    public static function isOpen(?string $value, CarbonInterface $now): ?bool
    {
        $value = trim((string) $value);

        if ($value === '') {
            return null;
        }

        if ($value === '24/7') {
            return true;
        }

        $now = $now->copy()->setTimezone('Asia/Kolkata');
        $today = $now->dayOfWeekIso;
        $minute = $now->hour * 60 + $now->minute;
        $todayRanges = null;

        foreach (array_filter(array_map('trim', explode(';', $value))) as $rule) {
            $parsed = self::parseRule($rule);

            if ($parsed === null) {
                return null;
            }

            [$days, $ranges] = $parsed;

            if (in_array($today, $days, true)) {
                $todayRanges = $ranges;
            }
        }

        if ($todayRanges === null) {
            return false;
        }

        foreach ($todayRanges as [$from, $to]) {
            if ($minute >= $from && $minute < $to) {
                return true;
            }
        }

        return false;
    }

    /** @return array{0: list<int>, 1: list<array{0: int, 1: int}>}|null */
    private static function parseRule(string $rule): ?array
    {
        if (! preg_match('/^(?:([A-Z][a-z](?:-[A-Z][a-z])?(?:,[A-Z][a-z](?:-[A-Z][a-z])?)*)\s+)?(.+)$/', $rule, $m)) {
            return null;
        }

        $days = $m[1] === '' ? array_values(self::DAYS) : self::parseDays($m[1]);
        $times = strtolower(trim($m[2]));

        if ($days === null) {
            return null;
        }

        if ($times === 'off' || $times === 'closed') {
            return [$days, []];
        }

        $ranges = [];

        foreach (explode(',', $times) as $range) {
            if (! preg_match('/^(\d{2}):(\d{2})-(\d{2}):(\d{2})$/', trim($range), $t)) {
                return null;
            }

            $from = (int) $t[1] * 60 + (int) $t[2];
            $to = (int) $t[3] * 60 + (int) $t[4];

            if ($to <= $from || $to > 24 * 60) {
                return null;
            }

            $ranges[] = [$from, $to];
        }

        return [$days, $ranges];
    }

    /** @return list<int>|null */
    private static function parseDays(string $part): ?array
    {
        $days = [];

        foreach (explode(',', $part) as $chunk) {
            $ends = explode('-', $chunk);
            $from = self::DAYS[$ends[0]] ?? null;
            $to = self::DAYS[$ends[1] ?? $ends[0]] ?? null;

            if ($from === null || $to === null) {
                return null;
            }

            // Wraps the week end: Sa-Mo is Sa, Su, Mo.
            for ($d = $from, $n = 0; $n < 7; $d = $d % 7 + 1, $n++) {
                $days[] = $d;

                if ($d === $to) {
                    break;
                }
            }
        }

        return array_values(array_unique($days));
    }
}
