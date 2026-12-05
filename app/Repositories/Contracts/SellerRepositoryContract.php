<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Enums\SellerStatus;
use App\Models\CommissionSlab;
use App\Models\Seller;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

interface SellerRepositoryContract
{
    /** Query for the admin seller list to sort, filter and paginate. */
    public function query(): Builder;

    public function find(int $id): ?Seller;

    /** Seller with everything the KYC viewer shows, in one trip. */
    public function findForReview(int $id): ?Seller;

    public function slugExists(string $slug, ?int $ignoreId = null): bool;

    /** @return array<int, string> id => store name, for a store select box or filter. */
    public function sellerOptions(): array;

    /** @return array<string, int> status value => count, for list filter badges */
    public function countsByStatus(): array;

    public function pendingKycCount(): int;

    public function countWithStatus(SellerStatus $status): int;

    /**
     * Every per-seller override, newest first. The shared slab is never listed
     * here — an override is always its own row.
     *
     * @return Collection<int, CommissionSlab>
     */
    public function commissionOverrides(Seller $seller): Collection;

    /** The slab a new order would snapshot today: the override if one is live, else the vertical default. */
    public function effectiveCommissionSlab(Seller $seller): ?CommissionSlab;
}
