<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\ProviderSlot;
use App\Repositories\Contracts\ProviderSlotRepositoryContract;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

final class ProviderSlotRepository implements ProviderSlotRepositoryContract
{
    public function between(int $sellerId, string $from, string $to): Collection
    {
        return ProviderSlot::query()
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
        return ProviderSlot::query()
            ->where('seller_id', $sellerId)
            ->where('weekday', $weekday)
            ->where('starts_at', $time.':00')
            ->where(fn (Builder $q) => $this->repeatingIn($q, $from, $to))
            ->when($exceptId !== null, fn (Builder $q) => $q->whereKeyNot($exceptId))
            ->exists();
    }

    public function openOnQuery(string $date, int $weekday): Builder
    {
        return ProviderSlot::query()
            ->where('provider_slots.is_active', true)
            ->where('provider_slots.is_removed', false)
            ->where(fn (Builder $q) => $q
                ->where('provider_slots.slot_date', $date)
                ->orWhere(fn (Builder $weekly) => $this->repeatingIn($weekly, $date, $date)
                    ->where('provider_slots.weekday', $weekday)
                    ->whereNotExists(fn ($own) => $own->selectRaw('1')->from('provider_slots as own')
                        ->whereColumn('own.seller_id', 'provider_slots.seller_id')
                        ->where('own.slot_date', $date)
                        ->where(fn ($same) => $same
                            ->whereColumn('own.replaces_slot_id', 'provider_slots.id')
                            ->orWhere(fn ($time) => $time->where('own.is_removed', false)
                                ->whereColumn('own.starts_at', 'provider_slots.starts_at'))))));
    }

    /** Repeating rows whose period touches [from, to]; null is an open end. */
    private function repeatingIn(Builder $query, ?string $from, ?string $to): Builder
    {
        return $query->whereNull('provider_slots.slot_date')
            ->when($to !== null, fn (Builder $q) => $q->where(fn (Builder $b) => $b
                ->whereNull('provider_slots.starts_on')->orWhere('provider_slots.starts_on', '<=', $to)))
            ->when($from !== null, fn (Builder $q) => $q->where(fn (Builder $b) => $b
                ->whereNull('provider_slots.ends_on')->orWhere('provider_slots.ends_on', '>=', $from)));
    }
}
