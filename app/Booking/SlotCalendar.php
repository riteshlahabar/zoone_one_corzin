<?php

declare(strict_types=1);

namespace App\Booking;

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
     * Every open slot on an IST date, each marked free or taken.
     *
     * @return list<array{time: string, label: string, period: string, available: bool, starts_at: CarbonImmutable}>
     */
    public function slotsOn(int $sellerId, CarbonImmutable $istDate, int $durationMaxMinutes, ?int $ignoreBookingId = null): array
    {
        $day = $istDate->setTimezone(IstDate::TIMEZONE)->startOfDay();

        if (! $this->isWithinHorizon($day)) {
            return [];
        }

        $template = $this->resolver->openOn($sellerId, $day);

        if ($template->isEmpty()) {
            return [];
        }

        $load = $this->bookings->slotLoad(
            $sellerId,
            StoredTime::of($day),
            StoredTime::of($day->endOfDay()->addMinutes($durationMaxMinutes)),
            $ignoreBookingId,
        );
        $earliest = IstDate::now()->addMinutes(self::LEAD_MINUTES);
        $result = [];

        foreach ($template as $slot) {
            $start = CarbonImmutable::createFromFormat('Y-m-d H:i:s', $day->format('Y-m-d').' '.$this->hms((string) $slot->starts_at), IstDate::TIMEZONE);
            $end = $start->addMinutes($durationMaxMinutes);
            $overlapping = $load->filter(fn ($b): bool => $b->starts_at < $end && $b->ends_at > $start)->count();

            $result[] = [
                'time' => $start->format('H:i'),
                'label' => $start->format('h:i A'),
                'period' => $this->period((int) $start->format('H')),
                'available' => $start >= $earliest && $overlapping < (int) $slot->capacity,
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

    /** @return list<string> the dates (Y-m-d) of a range with an open slot, inside the horizon */
    public function openDates(int $sellerId, CarbonImmutable $from, CarbonImmutable $to): array
    {
        $today = IstDate::today();
        $from = $from->max($today);
        $to = $to->min($today->addDays(self::HORIZON_DAYS));

        return array_keys(array_filter(
            $from > $to ? [] : $this->resolver->between($sellerId, $from, $to),
            fn (Collection $slots): bool => $slots->contains(fn (ProviderSlot $slot): bool => $slot->is_active),
        ));
    }

    public function isWithinHorizon(CarbonImmutable $istDay): bool
    {
        $today = IstDate::today();

        return $istDay->greaterThanOrEqualTo($today)
            && $istDay->lessThanOrEqualTo($today->addDays(self::HORIZON_DAYS));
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
