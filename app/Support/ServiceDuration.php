<?php

declare(strict_types=1);

namespace App\Support;

/**
 * A package's duration as the min/max pair the design prints ("2–3 hours").
 * The max is what the slot calendar blocks, so a job that runs long cannot
 * double-book the provider.
 */
final class ServiceDuration
{
    public function __construct(
        public readonly ?int $minMinutes,
        public readonly ?int $maxMinutes,
    ) {}

    /** The span across a service's packages: the smallest min, the largest max. */
    public static function across(iterable $packages): self
    {
        $min = null;
        $max = null;

        foreach ($packages as $package) {
            $low = $package->duration_min_minutes ?? $package->duration_max_minutes;
            $high = $package->duration_max_minutes;
            $min = $low === null ? $min : ($min === null ? $low : min($min, $low));
            $max = $high === null ? $max : ($max === null ? $high : max($max, $high));
        }

        return new self($min, $max);
    }

    public function isKnown(): bool
    {
        return $this->maxMinutes !== null;
    }

    /** "2–3 hours", "45 min", "1–1.5 hours", or '' when unknown. */
    public function label(): string
    {
        if ($this->maxMinutes === null) {
            return '';
        }

        $min = $this->minMinutes ?? $this->maxMinutes;

        if ($this->maxMinutes < 60) {
            return $min === $this->maxMinutes ? "{$min} min" : "{$min}–{$this->maxMinutes} min";
        }

        $low = self::hours($min);
        $high = self::hours($this->maxMinutes);

        if ($low === $high) {
            return $high.($high === '1' ? ' hour' : ' hours');
        }

        return "{$low}–{$high} hours";
    }

    /** To the minute, for a total: "75 min", "30–45 min", "2 hr 15 min – 3 hr". */
    public function exactLabel(): string
    {
        if ($this->maxMinutes === null) {
            return '';
        }

        $min = $this->minMinutes ?? $this->maxMinutes;

        if ($this->maxMinutes < 120) {
            return $min === $this->maxMinutes ? "{$min} min" : "{$min}–{$this->maxMinutes} min";
        }

        return ($min === $this->maxMinutes ? '' : self::exact($min).' – ').self::exact($this->maxMinutes);
    }

    /** The length inside a sentence: "a 3-hour service", "an 80-minute service". */
    public static function named(int $minutes): string
    {
        $length = $minutes >= 60 && $minutes % 30 === 0 ? self::hours($minutes).'-hour' : "{$minutes}-minute";

        return (preg_match('/^(8|1[18](?!\d))/', $length) === 1 ? 'an ' : 'a ').$length.' service';
    }

    private static function exact(int $minutes): string
    {
        $hours = intdiv($minutes, 60);

        return implode(' ', array_filter([
            $hours > 0 ? "{$hours} hr" : null,
            $minutes % 60 > 0 ? ($minutes % 60).' min' : null,
        ]));
    }

    private static function hours(int $minutes): string
    {
        $hours = round($minutes / 60, 1);

        return rtrim(rtrim(number_format($hours, 1, '.', ''), '0'), '.');
    }
}
