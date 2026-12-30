<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\CartService;
use App\Repositories\Contracts\CartServiceRepositoryContract;
use Illuminate\Support\Collection;

final class CartServiceRepository implements CartServiceRepositoryContract
{
    public function namesForCustomer(int $customerId): array
    {
        // Newest first puts the shops in order; each shop's own list is turned round again.
        return CartService::query()
            ->forCustomer($customerId)
            ->join('items', 'items.id', '=', 'cart_services.item_id')
            ->orderByDesc('cart_services.id')
            ->toBase()
            ->get(['cart_services.item_id', 'items.seller_id', 'items.name'])
            ->groupBy('seller_id')
            ->map(fn (Collection $services): array => $services->reverse()->pluck('name', 'item_id')->all())
            ->all();
    }

    public function countForCustomer(int $customerId): int
    {
        // Runs on every storefront page of a signed-in customer.
        return CartService::query()->forCustomer($customerId)->count();
    }
}
