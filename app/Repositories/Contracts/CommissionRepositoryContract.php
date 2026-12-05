<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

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
    public function overlappingSharedSlabs(CommissionSlab|int|null $ignore, ?int $superCategoryId, string $from, ?string $to): Collection;

    /** Verticals that point their default at this slab. @return array<int, string> */
    public function defaultedVerticals(CommissionSlab $slab): array;
}
