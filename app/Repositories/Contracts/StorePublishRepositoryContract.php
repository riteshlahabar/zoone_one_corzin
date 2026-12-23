<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Models\Seller;

/** Stores waiting for ZooneOne to approve publishing them. */
interface StorePublishRepositoryContract
{
    /** The store with its row locked until the transaction ends; null when it is gone. */
    public function lock(int $storeId): ?Seller;

    public function waitingCount(): int;
}
