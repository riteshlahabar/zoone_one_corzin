<?php

declare(strict_types=1);

namespace Modules\Customer\Service\Livewire\Concerns;

use App\Booking\DayTimes;
use App\Booking\SlotCalendar;
use Carbon\CarbonImmutable;

/**
 * The free times of the chosen day, for the screens where a customer picks
 * one into `$time`. A chosen time that is no longer free is dropped with the
 * reason, so a taken slot is never left selected.
 */
trait OffersFreeSlots
{
    private const SLOT_TAKEN = 'That slot was just taken. Please pick another.';

    /** @return array{timeSlots: list<array{time: string, label: string, period: string, starts_at: CarbonImmutable}>, breakNotices: list<string>, noFreeTime: string} */
    private function freeSlots(int $sellerId, ?CarbonImmutable $day, int $durationMaxMinutes): array
    {
        $times = $day === null
            ? new DayTimes([], $durationMaxMinutes)
            : app(SlotCalendar::class)->timesOn($sellerId, $day, $durationMaxMinutes);

        if ($this->time !== '' && ! in_array($this->time, array_column($times->free, 'time'), true)) {
            $this->resetErrorBag('time');
            $this->addError('time', $times->reasonFor($this->time) ?? self::SLOT_TAKEN);
            $this->time = '';
        }

        return ['timeSlots' => $times->free, 'breakNotices' => $times->notices(), 'noFreeTime' => DayTimes::NONE_FREE];
    }

    private function notFreeMessage(int $sellerId, CarbonImmutable $startsAt, int $durationMaxMinutes): string
    {
        return app(SlotCalendar::class)->breakInTheWay($sellerId, $startsAt, $durationMaxMinutes) ?? self::SLOT_TAKEN;
    }
}
