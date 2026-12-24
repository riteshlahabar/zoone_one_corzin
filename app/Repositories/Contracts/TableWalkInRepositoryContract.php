<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Models\TableWalkIn;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/** Tables taken by guests without a booking. Every read is scoped to one store or one table. */
interface TableWalkInRepositoryContract
{
    /**
     * Walk-ins that hold a table at some moment between the two.
     *
     * @return Collection<int, TableWalkIn>
     */
    public function holding(int $sellerId, CarbonImmutable $from, CarbonImmutable $to): Collection;

    /** Walk-ins that hold this table from now on. */
    public function countOnTable(int $tableId): int;
}
