<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\Seller;
use App\Repositories\Contracts\SellerActivityRepositoryContract;
use Carbon\CarbonInterface;
use Illuminate\Support\LazyCollection;

final class SellerActivityRepository implements SellerActivityRepositoryContract
{
    /** Rows held in memory at once. Shared hosting, so this stays small. */
    private const CHUNK = 100;

    public function idleApprovedStores(CarbonInterface $cutoff): LazyCollection
    {
        return Seller::query()
            ->approved()
            ->whereNotNull('last_active_at')
            ->where('last_active_at', '<=', $cutoff)
            ->orderBy('id')
            ->lazyById(self::CHUNK);
    }
}
