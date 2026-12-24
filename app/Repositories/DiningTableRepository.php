<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\DiningTable;
use App\Repositories\Contracts\DiningTableRepositoryContract;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

final class DiningTableRepository implements DiningTableRepositoryContract
{
    public function queryForSeller(int $sellerId): Builder
    {
        return DiningTable::query()->where('seller_id', $sellerId);
    }

    public function findForSeller(int $id, int $sellerId): ?DiningTable
    {
        return $this->queryForSeller($sellerId)->whereKey($id)->first();
    }

    public function findByName(string $name, int $sellerId): ?DiningTable
    {
        return $this->queryForSeller($sellerId)->where('name', $name)->first();
    }

    public function byNameForSeller(int $sellerId): Collection
    {
        return $this->queryForSeller($sellerId)->get()->toBase()
            ->sortBy(fn (DiningTable $table): string => $table->name, SORT_NATURAL | SORT_FLAG_CASE)->values();
    }

    public function activeForSeller(int $sellerId): Collection
    {
        return $this->queryForSeller($sellerId)->where('is_active', true)
            ->orderBy('seats')->orderBy('name')->orderBy('id')->get();
    }
}
