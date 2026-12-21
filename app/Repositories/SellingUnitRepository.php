<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Enums\BusinessType;
use App\Enums\SellingUnitUse;
use App\Models\Item;
use App\Models\ItemChangeRequest;
use App\Models\SellingUnit;
use App\Repositories\Contracts\SellingUnitRepositoryContract;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

final class SellingUnitRepository implements SellingUnitRepositoryContract
{
    public function listQuery(): Builder
    {
        return SellingUnit::query()->addSelect([
            'items_count' => Item::query()->selectRaw('count(*)')->whereColumn('items.selling_unit_id', 'selling_units.id'),
        ]);
    }

    public function find(int $id): ?SellingUnit
    {
        return SellingUnit::query()->find($id);
    }

    public function findMany(array $ids): Collection
    {
        return SellingUnit::query()->whereIn('id', $ids)->get();
    }

    public function findByShortName(string $shortName): ?SellingUnit
    {
        return SellingUnit::query()->whereRaw('LOWER(short_name) = ?', [mb_strtolower(trim($shortName))])->first();
    }

    public function offeredTo(BusinessType $type): Collection
    {
        return SellingUnit::query()->active()->whereIn('used_for', SellingUnitUse::valuesFor($type))
            ->orderBy('name')->get();
    }

    public function usageCount(SellingUnit $unit): int
    {
        $change = ItemChangeRequest::query()->select('item_id')
            ->where('proposed->fields->selling_unit_id', (int) $unit->id);

        return Item::query()
            ->where(fn (Builder $any) => $any->where('selling_unit_id', $unit->id)->orWhereIn('id', $change))
            ->count();
    }
}
