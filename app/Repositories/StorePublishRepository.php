<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\Seller;
use App\Repositories\Contracts\StorePublishRepositoryContract;

final class StorePublishRepository implements StorePublishRepositoryContract
{
    public function lock(int $storeId): ?Seller
    {
        return Seller::query()->lockForUpdate()->find($storeId);
    }

    public function waitingCount(): int
    {
        return Seller::query()->awaitingPublishApproval()->count();
    }
}
