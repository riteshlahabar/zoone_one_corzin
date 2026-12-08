<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\ProviderSlot;
use App\Repositories\Contracts\ProviderSlotRepositoryContract;
use Illuminate\Support\Collection;

final class ProviderSlotRepository implements ProviderSlotRepositoryContract
{
    public function forSeller(int $sellerId): Collection
    {
        return ProviderSlot::query()
            ->where('seller_id', $sellerId)
            ->orderBy('weekday')
            ->orderBy('starts_at')
            ->get();
    }

    public function forWeekday(int $sellerId, int $weekday): Collection
    {
        return ProviderSlot::query()
            ->where('seller_id', $sellerId)
            ->where('weekday', $weekday)
            ->orderBy('starts_at')
            ->get();
    }

    public function workingWeekdays(int $sellerId): array
    {
        return ProviderSlot::query()
            ->where('seller_id', $sellerId)
            ->distinct()
            ->orderBy('weekday')
            ->pluck('weekday')
            ->map(fn (mixed $day): int => (int) $day)
            ->all();
    }
}
