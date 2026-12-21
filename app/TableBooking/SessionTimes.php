<?php

declare(strict_types=1);

namespace App\TableBooking;

use App\Support\IstDate;
use App\Support\TradingHours;
use Carbon\CarbonImmutable;

/**
 * What one session of table booking hours means on a calendar day. A table is
 * held for the whole hold time, so the last start is that long before the
 * session closes. A session may run past midnight, but every booking starts on
 * the day it is listed under.
 */
final class SessionTimes
{
    /** A longer session is a mixed-up AM and PM. */
    private const MAX_HOURS = 18;

    /** @return list<CarbonImmutable> */
    public static function starts(CarbonImmutable $day, string $opensAt, string $closesAt, int $holdMinutes): array
    {
        $start = $day->setTimeFromTimeString($opensAt);
        $close = self::closing($start, $closesAt);
        $starts = [];

        while ($start->isSameDay($day) && $start->addMinutes($holdMinutes) <= $close) {
            $starts[] = $start;
            $start = $start->addMinutes(TableBookingSettings::STEP_MINUTES);
        }

        return $starts;
    }

    /**
     * What is wrong with a week of sessions, by the field it belongs to.
     *
     * @param  array<int, list<array{opens: string, closes: string}>>  $week  by ISO weekday, times as H:i
     * @return array<string, string> "sessions.1.0.closes" => message
     */
    public static function problems(array $week, int $holdMinutes): array
    {
        $problems = [];

        foreach ($week as $weekday => $sessions) {
            $taken = [];

            foreach ($sessions as $index => $session) {
                $field = "sessions.{$weekday}.{$index}";
                [$start, $close] = [self::moment($session['opens']), null];

                if ($start === null) {
                    $problems["{$field}.opens"] = 'Enter when this timing starts on '.TradingHours::DAY_NAMES[$weekday].'.';
                }

                if (self::moment($session['closes']) === null) {
                    $problems["{$field}.closes"] = 'Enter when this timing ends on '.TradingHours::DAY_NAMES[$weekday].'.';
                } elseif ($start !== null) {
                    $close = self::closing($start, $session['closes']);
                }

                if ($start === null || $close === null) {
                    continue;
                }

                if ($start->diffInMinutes($close) > self::MAX_HOURS * 60) {
                    $problems["{$field}.closes"] = 'This timing is longer than '.self::MAX_HOURS.' hours. Check AM and PM.';
                } elseif (self::starts($start->startOfDay(), $session['opens'], $session['closes'], $holdMinutes) === []) {
                    $problems["{$field}.closes"] = 'Leave at least '.TableBookingSettings::durationLabel($holdMinutes).' after the start, the time a table is held.';
                }

                foreach ($taken as [$from, $to]) {
                    if ($start < $to && $close > $from) {
                        $problems["{$field}.opens"] = 'This overlaps another timing on '.TradingHours::DAY_NAMES[$weekday].'.';
                    }
                }

                $taken[] = [$start, $close];
            }
        }

        return $problems;
    }

    private static function closing(CarbonImmutable $start, string $closesAt): CarbonImmutable
    {
        $close = $start->setTimeFromTimeString($closesAt);

        return $close <= $start ? $close->addDay() : $close;
    }

    private static function moment(string $clock): ?CarbonImmutable
    {
        return preg_match('/^([01]\d|2[0-3]):[0-5]\d$/D', $clock) === 1 ? IstDate::today()->setTimeFromTimeString($clock) : null;
    }
}
