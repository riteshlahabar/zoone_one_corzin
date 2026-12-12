<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Enums\SellerStatus;
use App\Models\Seller;
use App\Repositories\Contracts\SellerActivityRepositoryContract;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\LazyCollection;

final class SellerActivityRepository implements SellerActivityRepositoryContract
{
    /** Rows held in memory at once. Shared hosting, so this stays small. */
    private const CHUNK = 100;

    public function idleApprovedStores(CarbonInterface $cutoff): LazyCollection
    {
        return Seller::query()
            ->approved()
            ->whereNotNull('last_active_at')
            ->where('last_active_at', '<=', $cutoff)
            ->orderBy('id')
            ->lazyById(self::CHUNK);
    }

    public function inactiveQuery(): Builder
    {
        return $this->withContext(Seller::query()->status(SellerStatus::Inactive));
    }

    public function atRiskQuery(CarbonInterface $quietSince): Builder
    {
        return $this->withContext(
            Seller::query()
                ->approved()
                ->whereNotNull('last_active_at')
                ->where('last_active_at', '<=', $quietSince),
        );
    }

    public function inactiveCount(): int
    {
        return Seller::query()->status(SellerStatus::Inactive)->count();
    }

    public function atRiskCount(CarbonInterface $quietSince): int
    {
        return $this->atRiskQuery($quietSince)->count();
    }

    private function withContext(Builder $query): Builder
    {
        return $query->with(['owner:id,name,email', 'category:id,name,parent_id,business_type', 'statusChangedBy:id,name']);
    }
}
