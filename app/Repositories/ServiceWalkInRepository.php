<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\ServiceWalkIn;
use App\Repositories\Contracts\ServiceWalkInRepositoryContract;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

final class ServiceWalkInRepository implements ServiceWalkInRepositoryContract
{
    public function holding(int $sellerId, CarbonImmutable $from, CarbonImmutable $to): Collection
    {
        return ServiceWalkIn::query()->where('seller_id', $sellerId)
            ->where('starts_at', '<', $to)->where('ends_at', '>', $from)
            ->orderBy('id')
            ->get()->toBase();
    }
}
