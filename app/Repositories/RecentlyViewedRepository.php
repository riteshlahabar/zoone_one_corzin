<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\RecentlyViewedItem;
use App\Repositories\Contracts\RecentlyViewedRepositoryContract;
use Illuminate\Database\Eloquent\Builder;

final class RecentlyViewedRepository implements RecentlyViewedRepositoryContract
{
    public function listQuery(int $customerId): Builder
    {
        return RecentlyViewedItem::query()
            ->forCustomer($customerId)
            ->join('items', 'items.id', '=', 'recently_viewed_items.item_id')
            ->select('recently_viewed_items.*')
            ->addSelect([
                'items.name as item_name',
                'items.selling_price as item_price_rupees',
            ])
            ->with(['item.seller:id,seller_account_id,is_published,store_name,status', 'item.variants'])
            ->orderByDesc('recently_viewed_items.viewed_at')
            ->orderByDesc('recently_viewed_items.id');
    }

    public function countForCustomer(int $customerId): int
    {
        return RecentlyViewedItem::query()->forCustomer($customerId)->count();
    }
}
