<?php

declare(strict_types=1);

namespace Modules\Customer\Service\Livewire\Concerns;

use App\Booking\SlotCalendar;
use Carbon\CarbonImmutable;

/**
 * The free times of the chosen day, for the screens where a customer picks
 * one into `$time`. A chosen time that is no longer free is dropped with a
 * message, so a taken slot is never left selected.
 */
trait OffersFreeSlots
{
    /** @return list<array{time: string, label: string, period: string, starts_at: CarbonImmutable}> */
    private function freeSlots(int $sellerId, ?CarbonImmutable $day, int $durationMaxMinutes): array
    {
        $slots = $day === null ? [] : app(SlotCalendar::class)->freeSlotsOn($sellerId, $day, $durationMaxMinutes);

        if ($this->time !== '' && ! in_array($this->time, array_column($slots, 'time'), true)) {
            $this->time = '';
            $this->resetErrorBag('time');
            $this->addError('time', $this->slotTakenMessage());
        }

        return $slots;
    }

    private function slotTakenMessage(): string
    {
        return 'That slot was just taken. Please pick another.';
    }

    private function noFreeTimeMessage(): string
    {
        return 'No free time on this day. Try another date.';
    }
}
