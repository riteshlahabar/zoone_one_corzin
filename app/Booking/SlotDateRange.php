<?php

declare(strict_types=1);

namespace App\Booking;

use App\Support\IstDate;
use Carbon\CarbonImmutable;
use InvalidArgumentException;

/**
 * The dates "Delete by dates" works on, both included, today or later. The
 * limits are those of the form that makes the slots. Built only through
 * from(), so a range that exists is valid.
 */
final readonly class SlotDateRange
{
    private function __construct(public CarbonImmutable $from, public CarbonImmutable $to) {}

    /** @param  array<string, mixed>  $dates  from, to */
    public static function from(array $dates, int $maxDays, int $maxAheadDays): self
    {
        foreach (self::errors($dates, $maxDays, $maxAheadDays) as $message) {
            throw new InvalidArgumentException($message);
        }

        return new self(IstDate::tryParse($dates['from'])->startOfDay(), IstDate::tryParse($dates['to'])->startOfDay());
    }

    /**
     * One message per wrong field, in the order of the form.
     *
     * @param  array<string, mixed>  $dates
     * @return array<string, string>
     */
    public static function errors(array $dates, int $maxDays, int $maxAheadDays): array
    {
        $from = IstDate::tryParse($dates['from'] ?? '');
        $to = IstDate::tryParse($dates['to'] ?? '');
        $last = IstDate::today()->addDays($maxAheadDays);

        return array_filter([
            'from' => match (true) {
                $from === null => 'Pick the from date.',
                $from < IstDate::today() => 'The from date must be today or later.',
                $from > $last => 'The from date can be at most one year ahead.',
                default => null,
            },
            'to' => match (true) {
                $to === null => 'Pick the to date. Use the same date for one day.',
                $from !== null && $to < $from => 'The to date cannot be before the from date.',
                $to > $last => 'The to date can be at most one year ahead.',
                $from !== null && $from->diffInDays($to) >= $maxDays => "Choose at most {$maxDays} days at a time.",
                default => null,
            },
        ]);
    }

    /** "30/12/2026" or "30/12/2026 to 05/01/2027" */
    public function label(): string
    {
        $from = IstDate::date($this->from);

        return $this->from->equalTo($this->to) ? $from : $from.' to '.IstDate::date($this->to);
    }
}
