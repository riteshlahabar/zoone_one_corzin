<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Enums\BusinessType;
use App\Models\SellingUnit;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

interface SellingUnitRepositoryContract
{
    /** Every unit, with how many products and food items use it. */
    public function listQuery(): Builder;

    public function find(int $id): ?SellingUnit;

    /**
     * @param  list<int>  $ids
     * @return Collection<int, SellingUnit>
     */
    public function findMany(array $ids): Collection;

    /** "KG" and "kg" are one short name. */
    public function findByShortName(string $shortName): ?SellingUnit;

    /** Active units sellers of this business type may choose. @return Collection<int, SellingUnit> */
    public function offeredTo(BusinessType $type): Collection;

    /** Items using this unit, those whose waiting or refused change names it included. */
    public function usageCount(SellingUnit $unit): int;
}
