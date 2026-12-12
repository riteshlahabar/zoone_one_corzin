<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Enums\BusinessType;
use App\Models\CommissionSlab;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Commission slab queries. Screens and actions depend on this interface,
 * never on the concrete repository.
 */
interface CommissionRepositoryContract
{
    /** Every slab, shared and override, for the list screen to sort and filter. */
    public function slabQuery(): Builder;

    public function find(int $id): ?CommissionSlab;

    /**
     * Rows that would be damaged by deleting this slab.
     *
     * @return array<string, int> label => count, empty when the slab is free
     */
    public function references(CommissionSlab $slab): array;

    /**
     * Shared slabs whose effective window overlaps this one, within the same
     * vertical. Two live windows on one vertical are not resolvable by date,
     * so the screen warns before saving a second.
     *
     * @return Collection<int, CommissionSlab>
     */
    public function overlappingSharedSlabs(CommissionSlab|int|null $ignore, ?string $businessType, string $from, ?string $to, ?int $categoryId = null): Collection;

    /** Business types whose current default commission this shared slab is (decision #61). @return list<string> */
    public function defaultFor(CommissionSlab $slab): array;

    /** The live default commission for a business type: its own shared slab, else the platform-wide one. */
    public function sharedDefault(?BusinessType $type, ?int $ignoreId = null): ?CommissionSlab;

    /** The live commission set for one marketplace category, if any. */
    public function forCategory(int $categoryId): ?CommissionSlab;
}
