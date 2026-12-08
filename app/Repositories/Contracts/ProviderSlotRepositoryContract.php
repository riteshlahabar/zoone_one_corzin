<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use Illuminate\Support\Collection;

/** A provider's weekly slot template. Writes go through SaveProviderSlotsAction. */
interface ProviderSlotRepositoryContract
{
    /** Every slot, Monday first, earliest first. */
    public function forSeller(int $sellerId): Collection;

    /** One weekday's slots (ISO 1–7), earliest first. */
    public function forWeekday(int $sellerId, int $weekday): Collection;

    /** @return list<int> the ISO weekdays this provider works at all */
    public function workingWeekdays(int $sellerId): array;
}
