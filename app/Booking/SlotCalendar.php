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
 * A slot is free when the number of slot-holding bookings that overlap
 * [start, start + package max duration) is below the slot's capacity. The
 * max is what blocks, so a job that runs long cannot double-book the
 * provider. Which slots a date has comes from SlotResolver. Slot times are
 * IST wall clock; database values go
 * through StoredTime (the app timezone) so they read back as the same instant.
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

        $template = $this->resolver->openOn($sellerId, $day);

        if ($template->isEmpty()) {
            return [];
        }

        $load = $this->loadBetween($sellerId, $day, $day, $durationMaxMinutes, $ignoreBookingId);
        $result = [];

        foreach ($this->startsStillAhead($template, $day->format('Y-m-d'), $this->earliestStart()) as [$slot, $start]) {
            $result[] = [
                'time' => $start->format('H:i'),
                'label' => $start->format('h:i A'),
                'period' => $this->period((int) $start->format('H')),
                'available' => $this->hasRoom($slot, $start, $durationMaxMinutes, $load),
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

        $load = $this->loadBetween($sellerId, $from, $to, $durationMaxMinutes, null);
        $earliest = $this->earliestStart();

        foreach ($this->resolver->between($sellerId, $from, $to) as $date => $slots) {
            $starts = $this->startsStillAhead($slots->where('is_active', true), $date, $earliest);

            if ($starts !== []) {
                $states[$date] = collect($starts)->contains(fn (array $s): bool => $this->hasRoom($s[0], $s[1], $durationMaxMinutes, $load))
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
     * The spans already held from the first day until a job started late on
     * the last one would end, as plain timestamps: they are compared often.
     *
     * @return list<array{int, int}>
     */
    private function loadBetween(int $sellerId, CarbonImmutable $first, CarbonImmutable $last, int $durationMaxMinutes, ?int $ignoreBookingId): array
    {
        return $this->bookings->slotLoad(
            $sellerId,
            StoredTime::of($first->startOfDay()),
            StoredTime::of($last->endOfDay()->addMinutes($durationMaxMinutes)),
            $ignoreBookingId,
        )->map(fn (Booking $b): array => [$b->starts_at->getTimestamp(), $b->ends_at->getTimestamp()])->values()->all();
    }

    /**
     * A slot that has passed, or starts inside the minimum notice, is left
     * out: it is not full, it is simply gone.
     *
     * @param  Collection<int, ProviderSlot>  $slots
     * @return list<array{ProviderSlot, CarbonImmutable}>
     */
    private function startsStillAhead(Collection $slots, string $date, CarbonImmutable $earliest): array
    {
        return $slots->map(fn (ProviderSlot $slot): array => [$slot, $this->startOf($slot, $date)])
            ->filter(fn (array $s): bool => $s[1] >= $earliest)
            ->values()
            ->all();
    }

    /** @param  list<array{int, int}>  $load */
    private function hasRoom(ProviderSlot $slot, CarbonImmutable $start, int $durationMaxMinutes, array $load): bool
    {
        $from = $start->getTimestamp();
        $to = $start->addMinutes($durationMaxMinutes)->getTimestamp();
        $overlapping = array_filter($load, fn (array $held): bool => $held[0] < $to && $held[1] > $from);

        return count($overlapping) < (int) $slot->capacity;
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
