<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\CommissionSlab;
use App\Models\OrderLine;
use App\Models\SuperCategory;
use App\Repositories\Contracts\CommissionRepositoryContract;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

final class CommissionRepository implements CommissionRepositoryContract
{
    public function slabQuery(): Builder
    {
        return CommissionSlab::query()->with(['superCategory:id,name', 'seller:id,store_name']);
    }

    public function find(int $id): ?CommissionSlab
    {
        return CommissionSlab::query()->find($id);
    }

    public function references(CommissionSlab $slab): array
    {
        $references = [];

        // nullOnDelete: deleting the slab would silently leave the vertical with
        // no commission at all, and the next order there would have none to snapshot.
        $verticals = count($this->defaultedVerticals($slab));

        if ($verticals > 0) {
            $references[$verticals === 1 ? 'vertical using it as the default' : 'verticals using it as the default'] = $verticals;
        }

        // Also nullOnDelete, and the slab id is what makes a payout statement
        // traceable back to the rate it was built from.
        $lines = OrderLine::query()->where('commission_slab_id', $slab->id)->count();

        if ($lines > 0) {
            $references[$lines === 1 ? 'order line charged on it' : 'order lines charged on it'] = $lines;
        }

        return $references;
    }

    public function overlappingSharedSlabs(CommissionSlab|int|null $ignore, ?int $superCategoryId, string $from, ?string $to): Collection
    {
        $ignoreId = $ignore instanceof CommissionSlab ? $ignore->id : $ignore;

        return CommissionSlab::query()
            ->whereNull('seller_id')
            ->where('is_active', true)
            // whereNull, not where(..., null). The seeded "Platform default"
            // slab carries no vertical, and `super_category_id = null` matches
            // no row at all — which would have let a second platform-wide slab
            // save with no overlap warning at all.
            ->when(
                $superCategoryId === null,
                fn (Builder $q) => $q->whereNull('super_category_id'),
                fn (Builder $q) => $q->where('super_category_id', $superCategoryId),
            )
            ->when($ignoreId !== null, fn (Builder $q) => $q->whereKeyNot($ignoreId))
            // Two windows overlap unless one ends before the other starts.
            ->whereDate('effective_from', '<=', $to ?? '9999-12-31')
            ->where(function (Builder $q) use ($from): void {
                $q->whereNull('effective_to')->orWhereDate('effective_to', '>=', $from);
            })
            ->orderBy('effective_from')
            ->get();
    }

    public function defaultedVerticals(CommissionSlab $slab): array
    {
        return SuperCategory::query()
            ->where('default_commission_slab_id', $slab->id)
            ->orderBy('name')
            ->pluck('name', 'id')
            ->all();
    }
}
