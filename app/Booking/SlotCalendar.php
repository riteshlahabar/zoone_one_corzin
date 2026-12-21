<?php

declare(strict_types=1);

namespace App\Booking;

use App\Enums\BookingDayState;
use App\Models\Booking;
use App\Models\ProviderSlot;
use App\Repositories\Contracts\BookingRepositoryContract;
use App\Support\IstDate;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Which start times a provider can still take on a day.
 *
 * A slot is free when one more job fits over [start, start + package max
 * duration): RunningJobs counts how many run at the same moment, against the
 * capacity of the slot and of every slot the job runs into. The max is what counts, so a job that runs long cannot double-book
 * the provider. Capacity is per store, across all its services. Which slots a
 * date has comes from SlotResolver. Slot times are IST wall clock; database
 * values go through StoredTime (the app timezone) so they read back as the
 * same instant.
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
    ) {}

    /**
     * The start times a customer may still take on an IST date for a job of
     * this length. The one list every customer screen shows: a full slot, one
     * that has passed and one inside the minimum notice are all left out.
     *
     * @return list<array{time: string, label: string, period: string, available: bool, starts_at: CarbonImmutable}>
     */
    public function freeSlotsOn(int $sellerId, CarbonImmutable $istDate, int $durationMaxMinutes, ?int $ignoreBookingId = null): array
    {
        return array_values(array_filter(
            $this->slotsOn($sellerId, $istDate, $durationMaxMinutes, $ignoreBookingId),
            fn (array $slot): bool => $slot['available'],
        ));
    }

    /**
     * Every open slot on an IST date that can still be booked in time, each
     * marked free or full.
     *
     * @return list<array{time: string, label: string, period: string, available: bool, starts_at: CarbonImmutable}>
     */
    private function slotsOn(int $sellerId, CarbonImmutable $istDate, int $durationMaxMinutes, ?int $ignoreBookingId): array
    {
        $day = $istDate->setTimezone(IstDate::TIMEZONE)->startOfDay();

        if (! $this->isWithinHorizon($day)) {
            return [];
        }

        $date = $day->format('Y-m-d');
        [$days, $jobs] = $this->slotsAndJobs($sellerId, $day, $day, $durationMaxMinutes, $ignoreBookingId);
        $result = [];

        foreach ($this->startsStillAhead($days[$date], $date, $this->earliestStart()) as [$slot, $start]) {
            $result[] = [
                'time' => $start->format('H:i'),
                'label' => $start->format('h:i A'),
                'period' => $this->period((int) $start->format('H')),
                'available' => $this->hasRoom($slot, $start, $durationMaxMinutes, $jobs),
                'starts_at' => StoredTime::of($start),
            ];
        }

        return $result;
    }

    /** Whether one exact start (UTC) is free for a job of this length. */
    public function isFree(int $sellerId, CarbonImmutable $startsAtUtc, int $durationMaxMinutes, ?int $ignoreBookingId = null): bool
    {
        $istDate = $startsAtUtc->setTimezone(IstDate::TIMEZONE);

        foreach ($this->slotsOn($sellerId, $istDate, $durationMaxMinutes, $ignoreBookingId) as $slot) {
            if ($slot['starts_at']->equalTo($startsAtUtc)) {
                return $slot['available'];
            }
        }

        return false;
    }

    /**
     * What the calendar says about each date of a range, for a job of this
     * length. Two queries however long the range is: its slots, its bookings.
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
                $states[$date] = collect($starts)->contains(fn (array $s): bool => $this->hasRoom($s[0], $s[1], $durationMaxMinutes, $jobs))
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
     * standing on them or reaching into them. Always two queries.
     *
     * @return array{array<string, Collection<int, ProviderSlot>>, RunningJobs}
     */
    private function slotsAndJobs(int $sellerId, CarbonImmutable $first, CarbonImmutable $last, int $durationMaxMinutes, ?int $ignoreBookingId): array
    {
        $held = $this->bookings->slotLoad(
            $sellerId,
            StoredTime::of($first->startOfDay()),
            StoredTime::of($last->endOfDay()->addMinutes($durationMaxMinutes)),
            $ignoreBookingId,
        )->map(fn (Booking $b): array => [
            $b->starts_at->toImmutable()->setTimezone(IstDate::TIMEZONE), $b->ends_at->getTimestamp(),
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
