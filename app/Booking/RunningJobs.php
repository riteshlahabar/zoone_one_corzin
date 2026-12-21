<?php

declare(strict_types=1);

namespace App\Booking;

/**
 * The jobs a provider already has around a time, and whether one more fits.
 *
 * What counts is how many run at the same moment, not how many touch the
 * window: 09:00–11:00 and 11:00–13:00 need one place, not two, and a job
 * ending as the next starts does not meet it.
 *
 * Times are plain timestamps, because a month calendar compares them often.
 */
final class RunningJobs
{
    /**
     * @param  list<array{from: int, to: int, capacity: ?int}>  $jobs  capacity of the slot each stands on; null when that slot is gone
     * @param  list<array{from: int, to: int, capacity: int}>  $slots  the provider's slots a job may run into
     */
    public function __construct(private readonly array $jobs, private readonly array $slots = []) {}

    /** The most jobs running at one moment of [from, to). */
    public function peak(int $from, int $to): int
    {
        // The number only ever rises where a job starts.
        $moments = [$from];

        foreach ($this->jobs as $job) {
            if ($job['from'] > $from && $job['from'] < $to) {
                $moments[] = $job['from'];
            }
        }

        return max(array_map(
            fn (int $at): int => count(array_filter($this->jobs, fn (array $job): bool => $job['from'] <= $at && $job['to'] > $at)),
            $moments,
        ));
    }

    /**
     * Whether a new job fits in [from, to) on a slot of this capacity. It may
     * go over neither its own slot's capacity nor, while they run together,
     * that of the slot any other job stands on, nor that of a slot it runs
     * into: the smallest one decides.
     */
    public function hasRoom(int $from, int $to, int $capacity): bool
    {
        if ($this->peak($from, $to) >= $capacity) {
            return false;
        }

        foreach ([...$this->jobs, ...$this->slots] as $job) {
            $together = [max($from, $job['from']), min($to, $job['to'])];

            if ($job['capacity'] !== null && $together[0] < $together[1] && $this->peak(...$together) >= $job['capacity']) {
                return false;
            }
        }

        return true;
    }
}
