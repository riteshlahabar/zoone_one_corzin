<?php

declare(strict_types=1);

namespace App\Booking;

use App\Models\Item;
use App\Models\ProviderSlot;
use App\Support\ServiceDuration;
use Illuminate\Support\Collection;

/** Tells the provider when its longest service cannot be booked before a break of a date. */
final class LongServiceHint
{
    /**
     * @param  ?Item  $longest  the longest package the store offers
     * @param  Collection<int, ProviderSlot>  $slots  the date's slots, earliest first
     */
    public static function for(?Item $longest, Collection $slots): ?string
    {
        $first = $slots->firstWhere('is_active', true);

        if ($longest === null || $first === null) {
            return null;
        }

        $open = ClockTime::minutes($first->startLabel());
        $tooShort = [];

        foreach (ClosedPeriod::between($slots) as $closed) {
            if ($closed->from > $open && $closed->from - $open < $longest->duration_max_minutes) {
                $tooShort[] = ProviderSlot::clock(ClockTime::of($open)).' to '.ProviderSlot::clock(ClockTime::of($closed->from));
            }

            $open = $closed->to;
        }

        return $tooShort === [] ? null : sprintf(
            '%s – %s takes up to %s, so customers cannot book it from %s.',
            $longest->parent->name,
            $longest->name,
            (new ServiceDuration(null, $longest->duration_max_minutes))->label(),
            collect($tooShort)->join(', ', ' or '),
        );
    }
}
