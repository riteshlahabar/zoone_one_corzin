<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Enums\SellerStatus;
use App\Models\Seller;
use Illuminate\Database\Eloquent\Builder;

interface SellerRepositoryContract
{
    /** Query for the admin seller list to sort, filter and paginate. */
    public function query(): Builder;

    public function find(int $id): ?Seller;

    /** Seller with everything the KYC viewer shows, in one trip. */
    public function findForReview(int $id): ?Seller;

    public function slugExists(string $slug, ?int $ignoreId = null): bool;

    /** @return array<string, int> status value => count, for list filter badges */
    public function countsByStatus(): array;

    public function pendingKycCount(): int;

    public function countWithStatus(SellerStatus $status): int;
}
