<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use Illuminate\Database\Eloquent\Builder;

/**
 * Wishlist reads. Every method takes the customer id and scopes to it, so an
 * item id arriving from a button can only ever be checked inside that account.
 */
interface WishlistRepositoryContract
{
    /**
     * The My Wishlist list, newest save first, as a query so the screen
     * paginates and exports server-side. Each row carries `item_name` and
     * `item_price_paise` from a join, which is what the sort and search use.
     */
    public function listQuery(int $customerId): Builder;

    public function has(int $customerId, int $itemId): bool;

    /**
     * Which of these items the customer has saved, in one query — for the
     * hearts on a page of cards.
     *
     * @param  list<int>  $itemIds
     * @return list<int>
     */
    public function savedAmong(int $customerId, array $itemIds): array;

    /**
     * Every item id the customer has saved, in one query — for the hearts on
     * the product cards of a storefront page, whatever builds those cards.
     *
     * @return list<int>
     */
    public function savedItemIds(int $customerId): array;

    public function countForCustomer(int $customerId): int;
}
