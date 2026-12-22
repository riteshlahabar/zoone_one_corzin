<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\WishlistItem;
use App\Repositories\Contracts\WishlistRepositoryContract;
use Illuminate\Database\Eloquent\Builder;

final class WishlistRepository implements WishlistRepositoryContract
{
    public function listQuery(int $customerId): Builder
    {
        return WishlistItem::query()
            ->forCustomer($customerId)
            ->join('items', 'items.id', '=', 'wishlist_items.item_id')
            ->select('wishlist_items.*')
            ->addSelect([
                'items.name as item_name',
                'items.selling_price as item_price_rupees',
            ])
            ->with(['item.seller:id,seller_account_id,is_published,store_name,status', 'item.variants'])
            ->orderByDesc('wishlist_items.id');
    }

    public function has(int $customerId, int $itemId): bool
    {
        return WishlistItem::query()
            ->forCustomer($customerId)
            ->where('item_id', $itemId)
            ->exists();
    }

    public function savedAmong(int $customerId, array $itemIds): array
    {
        $ids = array_values(array_unique(array_map('intval', $itemIds)));

        if ($ids === []) {
            return [];
        }

        return WishlistItem::query()
            ->forCustomer($customerId)
            ->whereIn('item_id', $ids)
            ->pluck('item_id')
            ->map(fn ($id): int => (int) $id)
            ->all();
    }

    public function savedItemIds(int $customerId): array
    {
        return WishlistItem::query()
            ->forCustomer($customerId)
            ->pluck('item_id')
            ->map(fn ($id): int => (int) $id)
            ->all();
    }

    public function countForCustomer(int $customerId): int
    {
        return WishlistItem::query()->forCustomer($customerId)->count();
    }
}
