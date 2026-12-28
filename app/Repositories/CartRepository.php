<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\Cart;
use App\Models\CartLine;
use App\Repositories\Contracts\CartRepositoryContract;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

final class CartRepository implements CartRepositoryContract
{
    public function findForStore(int $customerId, int $sellerId): ?Cart
    {
        return $this->query($customerId)
            ->where('seller_id', $sellerId)
            ->first();
    }

    public function findForCustomer(int $cartId, int $customerId): ?Cart
    {
        return $this->query($customerId)
            ->whereKey($cartId)
            ->first();
    }

    public function allForCustomer(int $customerId): Collection
    {
        return $this->query($customerId)
            ->orderByDesc('updated_at')
            ->get();
    }

    public function findLineForCustomer(int $cartLineId, int $customerId): ?CartLine
    {
        // The ownership test is a join the database does, not a check the
        // caller has to remember: a line id from a tampered form matches nothing.
        return CartLine::query()
            ->with(['item', 'cart.seller'])
            ->whereKey($cartLineId)
            ->whereHas('cart', fn (Builder $q) => $q->where('customer_id', $customerId))
            ->first();
    }

    public function findLine(Cart $cart, int $itemId): ?CartLine
    {
        return $cart->lines()
            ->where('item_id', $itemId)
            ->first();
    }

    public function findLineOfItem(int $itemId, int $customerId): ?CartLine
    {
        return $this->linesOf($customerId)
            ->with(['item', 'cart'])
            ->where('item_id', $itemId)
            ->first();
    }

    public function quantitiesForCustomer(int $customerId): array
    {
        return $this->linesOf($customerId)
            ->pluck('quantity', 'item_id')
            ->all();
    }

    public function unitsForCustomer(int $customerId): int
    {
        return (int) CartLine::query()
            ->whereHas('cart', fn (Builder $q) => $q->where('customer_id', $customerId))
            ->sum('quantity');
    }

    public function linesForCustomer(int $customerId): int
    {
        // Runs on every storefront page of a signed-in customer: one count,
        // no basket or item loaded.
        return $this->linesOf($customerId)->count();
    }

    /** The lines in this customer's own baskets, whatever the store. */
    private function linesOf(int $customerId): Builder
    {
        return CartLine::query()
            ->whereIn('cart_id', Cart::query()->forCustomer($customerId)->select('id'));
    }

    /**
     * The one scoped starting point every read here shares, so the where
     * clause that keeps two customers' baskets apart is written once.
     */
    private function query(int $customerId): Builder
    {
        return Cart::query()
            ->with(['seller', 'lines.item'])
            ->forCustomer($customerId);
    }
}
