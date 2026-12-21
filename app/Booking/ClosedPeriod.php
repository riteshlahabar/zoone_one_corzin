<?php

declare(strict_types=1);

namespace App\Booking;

use App\Models\ProviderSlot;
use Illuminate\Support\Collection;

/**
 * A stretch of one date, between two slots a customer may book, in which the
 * provider does not work. Breaks are not stored, so they are read from the
 * slots each time: what no slot covers is a break, what a switched-off slot
 * covers is time the provider is not available.
 *
 * Only what is known counts. A slot of unknown length may last until the next
 * one starts, so nothing is claimed after it, and time after the last open
 * slot is not a break. Times are minutes since midnight.
 */
final readonly class ClosedPeriod
{
    private function __construct(
        public int $from,
        public int $to,
        public bool $isBreak,
    ) {}

    /**
     * @param  Collection<int, ProviderSlot>  $slots  one date's slots, earliest first, switched-off ones too
     * @return list<self> earliest first
     */
    public static function between(Collection $slots): array
    {
        $slots = $slots->values();
        $open = $off = [];

        foreach ($slots as $i => $slot) {
            $from = ClockTime::minutes($slot->startLabel());
            $next = $slots->get($i + 1);
            $to = match (true) {
                $slot->duration_minutes !== null => $from + $slot->duration_minutes,
                $next !== null => ClockTime::minutes($next->startLabel()),
                default => $from,
            };

            // A switched-off slot of unknown length closes nothing either.
            $slot->is_active || $slot->duration_minutes === null
                ? $open[] = ['from' => $from, 'to' => $to]
                : $off[] = ['from' => $from, 'to' => $to];
        }

        $active = $slots->where('is_active', true);

        if ($active->isEmpty()) {
            return [];
        }

        $end = ClockTime::minutes($active->first()->startLabel());
        $last = ClockTime::minutes($active->last()->startLabel());
        $periods = [];

        foreach ($open as $span) {
            $until = min($span['from'], $last);

            if ($until > $end) {
                array_push($periods, ...self::split($end, $until, $off));
            }

            $end = max($end, $span['to']);
        }

        return $periods;
    }

    /** Whether a job over [from, to) would run into it. */
    public function meets(int $from, int $to): bool
    {
        return $this->from < $to && $this->to > $from;
    }

    /** "The provider has a break from 01:00 PM to 02:00 PM" */
    public function sentence(): string
    {
        return ($this->isBreak ? 'The provider has a break from ' : 'The provider is not available from ')
            .ProviderSlot::clock(ClockTime::of($this->from)).' to '.ProviderSlot::clock(ClockTime::of($this->to));
    }

    /**
     * Closed time as breaks and switched-off stretches, side by side. Two
     * switched-off slots in a row are one stretch.
     *
     * @param  list<array{from: int, to: int}>  $off  earliest first
     * @return list<self>
     */
    private static function split(int $from, int $to, array $off): array
    {
        $parts = [];
        $offFrom = null;

        foreach ($off as $span) {
            $start = max($from, $span['from']);
            $end = min($to, $span['to']);

            if ($start >= $end) {
                continue;
            }

            if ($start > $from) {
                if ($offFrom !== null) {
                    $parts[] = new self($offFrom, $from, false);
                    $offFrom = null;
                }

                $parts[] = new self($from, $start, true);
            }

            $offFrom ??= $start;
            $from = $end;
        }

        if ($offFrom !== null) {
            $parts[] = new self($offFrom, $from, false);
        }

        if ($from < $to) {
            $parts[] = new self($from, $to, true);
        }

        return $parts;
    }
}
