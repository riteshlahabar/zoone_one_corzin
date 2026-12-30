<?php

declare(strict_types=1);

namespace App\Booking;

use App\Enums\BookingDayState;
use App\Models\Booking;
use App\Models\ProviderSlot;
use App\Models\ServiceWalkIn;
use App\Repositories\Contracts\BookingRepositoryContract;
use App\Repositories\Contracts\ServiceWalkInRepositoryContract;
use App\Support\IstDate;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Which start times a provider can still take on a day.
 *
 * A slot is free when one more job fits over [start, start + package max
 * duration) without running into a break of that date (ClosedPeriod).
 * RunningJobs counts how many run at the same moment, against the capacity of
 * the slot and of every slot the job runs into. The max is what counts, so a
 * job that runs long cannot double-book the provider. A walk-in counts as a
 * job for the time of its slot. Capacity is per store, across all its
 * services. Which slots a date has comes from SlotResolver.
 * Slot times are IST wall clock; database values go through StoredTime (the
 * app timezone) so they read back as the same instant.
 */
final class SlotCalendar
{
    /** A slot must start at least this far ahead, so the provider can respond. */
    public const LEAD_MINUTES = 60;

    /** How far ahead a customer may book. */
    public const HORIZON_DAYS = 60;

    public function __construct(
        private readonly SlotResolver $resolver,
        private readonly BookingRepositoryContract $bookings,
        private readonly ServiceWalkInRepositoryContract $walkIns,
    ) {}

    /**
     * The start times a customer may still take on an IST date for a job of
     * this length: a full slot, one that would run into a break, one that has
     * passed and one inside the minimum notice are all left out.
     *
     * @return list<array{time: string, label: string, period: string, starts_at: CarbonImmutable}>
     */
    public function freeSlotsOn(int $sellerId, CarbonImmutable $istDate, int $durationMaxMinutes, ?int $ignoreBookingId = null): array
    {
        return $this->timesOn($sellerId, $istDate, $durationMaxMinutes, $ignoreBookingId)->free;
    }

    /** The same times, with the reason for those a break withholds. What every screen shows. */
    public function timesOn(int $sellerId, CarbonImmutable $istDate, int $durationMaxMinutes, ?int $ignoreBookingId = null): DayTimes
    {
        $day = $istDate->setTimezone(IstDate::TIMEZONE)->startOfDay();

        if (! $this->isWithinHorizon($day)) {
            return new DayTimes([], $durationMaxMinutes);
        }

        $date = $day->format('Y-m-d');
        [$days, $jobs] = $this->slotsAndJobs($sellerId, $day, $day, $durationMaxMinutes, $ignoreBookingId);
        $closed = ClosedPeriod::between($days[$date]);
        $starts = [];

        foreach ($this->startsStillAhead($days[$date], $date, $this->earliestStart()) as [$slot, $start]) {
            $hasRoom = $this->hasRoom($slot, $start, $durationMaxMinutes, $jobs);
            $inTheWay = $hasRoom ? $this->closedDuring($slot, $durationMaxMinutes, $closed) : null;
            $starts[] = [
                'time' => $start->format('H:i'),
                'label' => $start->format('h:i A'),
                'period' => $this->period((int) $start->format('H')),
                'starts_at' => StoredTime::of($start),
                'available' => $hasRoom && $inTheWay === null,
                // Only for a start that nothing but the break withholds.
                'closed' => $inTheWay,
            ];
        }

        return new DayTimes($starts, $durationMaxMinutes);
    }

    /** Whether one exact start (UTC) is free for a job of this length. */
    public function isFree(int $sellerId, CarbonImmutable $startsAtUtc, int $durationMaxMinutes, ?int $ignoreBookingId = null): bool
    {
        foreach ($this->freeSlotsOn($sellerId, $startsAtUtc, $durationMaxMinutes, $ignoreBookingId) as $slot) {
            if ($slot['starts_at']->equalTo($startsAtUtc)) {
                return true;
            }
        }

        return false;
    }

    /** The message for a start a break withholds; null when it is free, or not free for another reason. */
    public function breakInTheWay(int $sellerId, CarbonImmutable $startsAtUtc, int $durationMaxMinutes, ?int $ignoreBookingId = null): ?string
    {
        return $this->timesOn($sellerId, $startsAtUtc, $durationMaxMinutes, $ignoreBookingId)
            ->reasonFor($startsAtUtc->setTimezone(IstDate::TIMEZONE)->format('H:i'));
    }

    /**
     * What the calendar says about each date of a range, for a job of this
     * length. Three queries however long the range is: its slots, its bookings
     * and its walk-ins.
     *
     * @return array<string, BookingDayState> by Y-m-d
     */
    public function dayStates(int $sellerId, CarbonImmutable $from, CarbonImmutable $to, int $durationMaxMinutes): array
    {
        $states = [];

        for ($day = $from->startOfDay(); $day <= $to; $day = $day->addDay()) {
            $states[$day->format('Y-m-d')] = BookingDayState::Closed;
        }

        $today = IstDate::today();
        $from = $from->max($today)->startOfDay();
        $to = $to->min($today->addDays(self::HORIZON_DAYS))->startOfDay();

        if ($from > $to) {
            return $states;
        }

        [$days, $jobs] = $this->slotsAndJobs($sellerId, $from, $to, $durationMaxMinutes, null);
        $earliest = $this->earliestStart();

        for ($day = $from; $day <= $to; $day = $day->addDay()) {
            $date = $day->format('Y-m-d');
            $starts = $this->startsStillAhead($days[$date], $date, $earliest);

            if ($starts !== []) {
                $closed = ClosedPeriod::between($days[$date]);
                $states[$date] = collect($starts)->contains(fn (array $s): bool => $this->closedDuring($s[0], $durationMaxMinutes, $closed) === null
                    && $this->hasRoom($s[0], $s[1], $durationMaxMinutes, $jobs))
                    ? BookingDayState::Open
                    : BookingDayState::Full;
            }
        }

        return $states;
    }

    public function isWithinHorizon(CarbonImmutable $istDay): bool
    {
        $today = IstDate::today();

        return $istDay->greaterThanOrEqualTo($today)
            && $istDay->lessThanOrEqualTo($today->addDays(self::HORIZON_DAYS));
    }

    /**
     * The slots of every date from the first to the last, and the jobs already
     * standing on them or reaching into them, walk-ins too. Always three queries.
     *
     * @return array{array<string, Collection<int, ProviderSlot>>, RunningJobs}
     */
    private function slotsAndJobs(int $sellerId, CarbonImmutable $first, CarbonImmutable $last, int $durationMaxMinutes, ?int $ignoreBookingId): array
    {
        $from = StoredTime::of($first->startOfDay());
        $to = StoredTime::of($last->endOfDay()->addMinutes($durationMaxMinutes));
        $held = $this->bookings->slotLoad($sellerId, $from, $to, $ignoreBookingId)->toBase()
            ->concat($this->walkIns->holding($sellerId, $from, $to))
            ->map(fn (Booking|ServiceWalkIn $job): array => [
                $job->starts_at->toImmutable()->setTimezone(IstDate::TIMEZONE), $job->ends_at->getTimestamp(),
            ])->values();

        // A job may have started the day before, or start after the last date.
        $starts = $held->pluck(0);
        $days = $this->resolver->between(
            $sellerId,
            $starts->push($first)->min()->startOfDay(),
            $starts->push($last->endOfDay()->addMinutes($durationMaxMinutes))->max()->startOfDay(),
        );

        return [$days, new RunningJobs($held->map(fn (array $job): array => [
            'from' => $job[0]->getTimestamp(),
            'to' => $job[1],
            'capacity' => $days[$job[0]->format('Y-m-d')]
                ->first(fn (ProviderSlot $slot): bool => $slot->startLabel() === $job[0]->format('H:i'))?->capacity,
        ])->all(), $this->windows($days))];
    }

    /**
     * Every slot as the time it covers, switched-off ones too: a job may run
     * into those, and their capacity still holds.
     *
     * @param  array<string, Collection<int, ProviderSlot>>  $days
     * @return list<array{from: int, to: int, capacity: int}>
     */
    private function windows(array $days): array
    {
        $windows = [];

        foreach ($days as $date => $slots) {
            foreach ($slots as $slot) {
                $from = $this->startOf($slot, $date)->getTimestamp();
                // Of unknown length: only its start, as in SlotBookings.
                $windows[] = ['from' => $from, 'to' => $from + 60 * ($slot->duration_minutes ?? 1), 'capacity' => (int) $slot->capacity];
            }
        }

        return $windows;
    }

    /**
     * The slots switched on whose time can still be booked. One that has
     * passed, or starts inside the minimum notice, is left out: it is not
     * full, it is simply gone.
     *
     * @param  Collection<int, ProviderSlot>  $slots
     * @return list<array{ProviderSlot, CarbonImmutable}>
     */
    private function startsStillAhead(Collection $slots, string $date, CarbonImmutable $earliest): array
    {
        return $slots->where('is_active', true)
            ->map(fn (ProviderSlot $slot): array => [$slot, $this->startOf($slot, $date)])
            ->filter(fn (array $s): bool => $s[1] >= $earliest)
            ->values()
            ->all();
    }

    private function hasRoom(ProviderSlot $slot, CarbonImmutable $start, int $durationMaxMinutes, RunningJobs $jobs): bool
    {
        return $jobs->hasRoom($start->getTimestamp(), $start->addMinutes($durationMaxMinutes)->getTimestamp(), (int) $slot->capacity);
    }

    /**
     * The first break a job started on this slot would run into.
     *
     * @param  list<ClosedPeriod>  $closed
     */
    private function closedDuring(ProviderSlot $slot, int $durationMaxMinutes, array $closed): ?ClosedPeriod
    {
        $from = ClockTime::minutes($slot->startLabel());

        foreach ($closed as $period) {
            if ($period->meets($from, $from + $durationMaxMinutes)) {
                return $period;
            }
        }

        return null;
    }

    private function earliestStart(): CarbonImmutable
    {
        return IstDate::now()->addMinutes(self::LEAD_MINUTES);
    }

    private function startOf(ProviderSlot $slot, string $date): CarbonImmutable
    {
        return CarbonImmutable::createFromFormat('Y-m-d H:i:s', $date.' '.$this->hms((string) $slot->starts_at), IstDate::TIMEZONE);
    }

    private function hms(string $time): string
    {
        return strlen($time) === 5 ? $time.':00' : substr($time, 0, 8);
    }

    private function period(int $hour): string
    {
        return match (true) {
            $hour < 12 => 'Morning',
            $hour < 17 => 'Afternoon',
            default => 'Evening',
        };
    }
}
