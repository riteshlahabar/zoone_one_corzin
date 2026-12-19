<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Models\ProviderSlot;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * A provider's slot rows. To know the slots of a date, ask
 * App\Booking\SlotResolver. Writes go through the slot actions.
 */
interface ProviderSlotRepositoryContract
{
    /**
     * Rows that may apply in a range of IST dates (Y-m-d, both included):
     * those of a date in it, and repeating ones whose period touches it.
     *
     * @return Collection<int, ProviderSlot>
     */
    public function between(int $sellerId, string $from, string $to): Collection;

    /**
     * Repeating rows of a weekday and time whose period touches this one.
     * A null bound is open.
     */
    public function repeatingExists(int $sellerId, int $weekday, string $time, ?string $from, ?string $to, ?int $exceptId = null): bool;

    /**
     * Rows open to customers on one IST date (Y-m-d), for a subquery over many
     * sellers. The same rule as SlotResolver::openOn(), in SQL.
     *
     * @return Builder<ProviderSlot>
     */
    public function openOnQuery(string $date, int $weekday): Builder;
}
