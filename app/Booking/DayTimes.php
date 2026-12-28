<?php

declare(strict_types=1);

namespace App\Booking;

use App\Support\ServiceDuration;
use Carbon\CarbonImmutable;

/**
 * The start times of one date for a job of one length: the free ones, and why
 * others are withheld when the job would run into a break.
 */
final readonly class DayTimes
{
    public const NONE_FREE = 'No free time on this day. Try another date.';

    public const TAKEN = 'That slot was just taken. Please pick another.';

    /** For several services, whose total may simply be longer than the free time. */
    public const TOO_SHORT_FOR_ALL = 'There is not enough free time then for all your services. Please pick another time.';

    /** @var list<array{time: string, label: string, period: string, starts_at: CarbonImmutable}> what a customer may take */
    public array $free;

    /** @param list<array{time: string, label: string, period: string, starts_at: CarbonImmutable, available: bool, closed: ?ClosedPeriod}> $starts */
    public function __construct(private array $starts, private int $durationMinutes)
    {
        $this->free = array_values(array_filter($starts, fn (array $s): bool => $s['available']));
    }

    /** @return list<string> one line per break that withheld a start */
    public function notices(): array
    {
        $lines = [];

        foreach ($this->starts as $start) {
            if ($start['closed'] !== null) {
                $lines[$start['closed']->from]['period'] = $start['closed'];
                $lines[$start['closed']->from]['labels'][] = $start['label'];
            }
        }

        return array_values(array_map(
            fn (array $line): string => $this->line($line['period'], collect($line['labels'])->join(', ', ' or ')),
            $lines,
        ));
    }

    /** Why this start ("11:00") is withheld for a break; null when that is not the reason. */
    public function reasonFor(string $time): ?string
    {
        foreach ($this->starts as $start) {
            if ($start['time'] === $time && $start['closed'] !== null) {
                return $this->line($start['closed'], $start['label']);
            }
        }

        return null;
    }

    private function line(ClosedPeriod $period, string $starts): string
    {
        return $period->sentence().', so '.ServiceDuration::named($this->durationMinutes)." cannot start at {$starts}.";
    }
}
