<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\TableBookingSlot;
use App\Repositories\Contracts\TableBookingSlotRepositoryContract;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

final class TableBookingSlotRepository implements TableBookingSlotRepositoryContract
{
    public function between(int $sellerId, string $from, string $to): Collection
    {
        return TableBookingSlot::query()
            ->where('seller_id', $sellerId)
            ->where(fn (Builder $q) => $q
                ->whereBetween('slot_date', [$from, $to])
                ->orWhere(fn (Builder $weekly) => $this->repeatingIn($weekly, $from, $to)))
            ->orderBy('starts_at')
            ->orderBy('id')
            ->get();
    }

    public function repeatingExists(int $sellerId, int $weekday, string $time, ?string $from, ?string $to, ?int $exceptId = null): bool
    {
        return TableBookingSlot::query()
            ->where('seller_id', $sellerId)
            ->where('weekday', $weekday)
            ->where('starts_at', $time.':00')
            ->where(fn (Builder $q) => $this->repeatingIn($q, $from, $to))
            ->when($exceptId !== null, fn (Builder $q) => $q->whereKeyNot($exceptId))
            ->exists();
    }

    public function hasActiveFrom(int $sellerId, string $from): bool
    {
        return TableBookingSlot::query()
            ->where('seller_id', $sellerId)
            ->where('is_active', true)
            ->where('is_removed', false)
            ->where(fn (Builder $q) => $q
                ->where('slot_date', '>=', $from)
                ->orWhere(fn (Builder $weekly) => $this->repeatingIn($weekly, $from, null)))
            ->exists();
    }

    /** Repeating rows whose period touches [from, to]; null is an open end. */
    private function repeatingIn(Builder $query, ?string $from, ?string $to): Builder
    {
        return $query->whereNull('slot_date')
            ->when($to !== null, fn (Builder $q) => $q->where(fn (Builder $b) => $b
                ->whereNull('starts_on')->orWhere('starts_on', '<=', $to)))
            ->when($from !== null, fn (Builder $q) => $q->where(fn (Builder $b) => $b
                ->whereNull('ends_on')->orWhere('ends_on', '>=', $from)));
    }
}
