<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\SellerAccountEvent;
use App\Repositories\Contracts\SellerAccountEventRepositoryContract;
use Illuminate\Database\Eloquent\Builder;

final class SellerAccountEventRepository implements SellerAccountEventRepositoryContract
{
    public function historyQuery(int $sellerId): Builder
    {
        return SellerAccountEvent::query()
            ->where('seller_id', $sellerId)
            ->with('actor:id,name');
    }
}
