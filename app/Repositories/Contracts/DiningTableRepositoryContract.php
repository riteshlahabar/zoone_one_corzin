<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Models\DiningTable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/** A restaurant's tables. Every read is scoped to one store. */
interface DiningTableRepositoryContract
{
    public function queryForSeller(int $sellerId): Builder;

    public function findForSeller(int $id, int $sellerId): ?DiningTable;

    public function findByName(string $name, int $sellerId): ?DiningTable;

    /** @return Collection<int, DiningTable> by name as people count (T2 before T10), switched-off ones too */
    public function byNameForSeller(int $sellerId): Collection;

    /** @return Collection<int, DiningTable> smallest first, the order they are given out in */
    public function activeForSeller(int $sellerId): Collection;
}
