<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Models\Cart;
use App\Models\CartLine;
use Illuminate\Database\Eloquent\Collection;

/**
 * Basket lookups. Every method takes the customer id and filters on it: a
 * cart or a line is only ever reachable through the account that owns it, so
 * no screen or endpoint can be handed an id from the browser and act on
 * someone else's basket.
 */
interface CartRepositoryContract
{
    /** This customer's basket at one store, lines and items loaded. */
    public function findForStore(int $customerId, int $sellerId): ?Cart;

    /** The basket behind a cart id, or null when it is not this customer's. */
    public function findForCustomer(int $cartId, int $customerId): ?Cart;

    /**
     * Every basket this customer is holding, one per store, newest first —
     * the "your baskets" list.
     *
     * @return Collection<int, Cart>
     */
    public function allForCustomer(int $customerId): Collection;

    /** One line inside this customer's own cart, or null. */
    public function findLineForCustomer(int $cartLineId, int $customerId): ?CartLine;

    /** The line this item already has in the cart, if any. */
    public function findLine(Cart $cart, int $itemId): ?CartLine;

    /** This customer's line of one item, whichever basket it is in, or null. */
    public function findLineOfItem(int $itemId, int $customerId): ?CartLine;

    /**
     * How many of each item this customer is holding, in one query — the
     * numbers on a page of product cards.
     *
     * @return array<int, int> item id => quantity
     */
    public function quantitiesForCustomer(int $customerId): array;

    /** Units across every basket. */
    public function unitsForCustomer(int $customerId): int;

    /** Different items (lines) across every basket — the number on the header's cart icon. */
    public function linesForCustomer(int $customerId): int;
}
