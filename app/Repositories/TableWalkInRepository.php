<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Booking\StoredTime;
use App\Models\TableWalkIn;
use App\Repositories\Contracts\TableWalkInRepositoryContract;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

final class TableWalkInRepository implements TableWalkInRepositoryContract
{
    public function holding(int $sellerId, CarbonImmutable $from, CarbonImmutable $to): Collection
    {
        return TableWalkIn::query()->where('seller_id', $sellerId)
            ->where('starts_at', '<', $to)->where('ends_at', '>', $from)
            ->get()->toBase();
    }

    public function countOnTable(int $tableId): int
    {
        return TableWalkIn::query()->where('dining_table_id', $tableId)->where('ends_at', '>', StoredTime::now())->count();
    }
}
