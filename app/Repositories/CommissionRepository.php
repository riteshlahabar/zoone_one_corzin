<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Enums\BusinessType;
use App\Models\CommissionSlab;
use App\Models\OrderLine;
use App\Repositories\Contracts\CommissionRepositoryContract;
use App\Support\IstDate;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

final class CommissionRepository implements CommissionRepositoryContract
{
    public function slabQuery(): Builder
    {
        return CommissionSlab::query()->with(['seller:id,seller_account_id,is_published,store_name', 'category:id,name']);
    }

    public function find(int $id): ?CommissionSlab
    {
        return CommissionSlab::query()->find($id);
    }

    public function references(CommissionSlab $slab): array
    {
        $references = [];

        // Deleting the current default of a business type would leave its next
        // order with no commission to snapshot.
        $types = count($this->defaultFor($slab));

        if ($types > 0) {
            $references[$types === 1 ? 'business type using it as the default' : 'business types using it as the default'] = $types;
        }

        // Also nullOnDelete, and the slab id is what makes a payout statement
        // traceable back to the rate it was built from.
        $lines = OrderLine::query()->where('commission_slab_id', $slab->id)->count();

        if ($lines > 0) {
            $references[$lines === 1 ? 'order line charged on it' : 'order lines charged on it'] = $lines;
        }

        return $references;
    }

    public function overlappingSharedSlabs(CommissionSlab|int|null $ignore, ?string $businessType, string $from, ?string $to, ?int $categoryId = null): Collection
    {
        $ignoreId = $ignore instanceof CommissionSlab ? $ignore->id : $ignore;

        return CommissionSlab::query()
            ->whereNull('seller_id')
            ->where('is_active', true)
            // A category commission only runs into another of the same category.
            ->when(
                $categoryId !== null,
                fn (Builder $q) => $q->where('category_id', $categoryId),
                fn (Builder $q) => $q->whereNull('category_id')->when(
                    // whereNull, not where(..., null): the seeded "Platform
                    // default" slab carries no business type.
                    $businessType === null,
                    fn (Builder $q) => $q->whereNull('business_type'),
                    fn (Builder $q) => $q->where('business_type', $businessType),
                ),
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

    public function defaultFor(CommissionSlab $slab): array
    {
        if ($slab->seller_id !== null) {
            return [];
        }

        $types = $slab->business_type === null ? [null, ...BusinessType::cases()] : [$slab->business_type];

        // Only where no other live shared slab would take over once it is gone.
        return collect($types)
            ->filter(fn (?BusinessType $type): bool => $this->sharedDefault($type)?->id === $slab->id
                && $this->sharedDefault($type, ignoreId: (int) $slab->id) === null)
            ->map(fn (?BusinessType $type): string => $type?->label() ?? 'Every business type')
            ->unique()->values()->all();
    }

    public function sharedDefault(?BusinessType $type, ?int $ignoreId = null): ?CommissionSlab
    {
        $today = IstDate::today();
        $live = fn (Builder $q) => $q->whereNull('seller_id')->effectiveOn($today)
            ->when($ignoreId !== null, fn (Builder $q) => $q->whereKeyNot($ignoreId))
            ->orderByDesc('effective_from')->orderByDesc('id');

        // A business type's own shared slab first, then the platform-wide one.
        // Category commissions are not defaults: they are asked for by category.
        return ($type === null ? null : CommissionSlab::query()->whereNull('category_id')->where('business_type', $type->value)->tap($live)->first())
            ?? CommissionSlab::query()->whereNull('category_id')->whereNull('business_type')->tap($live)->first();
    }

    /** The live commission set for one marketplace category (point 76), if any. */
    public function forCategory(int $categoryId): ?CommissionSlab
    {
        return CommissionSlab::query()->whereNull('seller_id')->where('category_id', $categoryId)
            ->effectiveOn(IstDate::today())->orderByDesc('effective_from')->orderByDesc('id')->first();
    }
}
