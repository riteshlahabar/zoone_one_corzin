<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Models\Order;
use App\Support\EarningsTotals;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * Order queries. Actions and Livewire screens depend on this interface, never
 * on the concrete repository.
 *
 * Note the two load paths: find() is the admin's, which legitimately reaches
 * every order, and findForSeller() is the seller panel's, which cannot reach
 * another store's. A seller screen using find() is an IDOR.
 */
interface OrderRepositoryContract
{
    /**
     * Query for the admin order list to sort, filter and paginate. Carries
     * lines_count, so the list shows a line count without a query per row.
     */
    public function query(): Builder;

    public function find(int $id): ?Order;

    /**
     * Order with lines, store, customer and every payment attempt, for the
     * admin detail screen, in one trip. Unscoped by design: the admin console
     * legitimately reaches every order, which is why it sits behind EnsureAdmin
     * and no other surface may call this.
     */
    public function findForDetail(int $id): ?Order;

    /** The only way a seller screen may load an order: scoped to its own store. */
    public function findForSeller(int $id, int $sellerId): ?Order;

    /**
     * The customer's own order. A third load path, and the same rule as the
     * seller's: the signed-in customer id is part of the query, so another
     * customer's order id is a 404 and not a receipt.
     */
    public function findForCustomer(int $id, int $customerId): ?Order;

    /**
     * The store orders placed in one checkout, which share one online payment.
     * Only this customer's own.
     *
     * @return Collection<int, Order>
     */
    public function ofCheckout(string $reference, int $customerId): Collection;

    /**
     * One customer's order history, newest first. Includes the orders still
     * waiting on payment: an abandoned checkout is a row the customer has to
     * be able to see and cancel.
     */
    public function historyQuery(int $customerId): Builder;

    /** The same orders with what a card needs: line photos, the store's logo and what is reviewed already. */
    public function withPhotos(Builder $orders): Builder;

    /** The seller queue: everything still moving, oldest first. */
    public function queueQuery(int $sellerId): Builder;

    /**
     * The three seller queues. Each is its own method rather than one query
     * plus a status filter, because the panel's three tabs are three different
     * jobs — decide, work, look up — and a tab must not be able to widen
     * itself into another's rows by posting a status.
     */
    public function incomingQuery(int $sellerId): Builder;

    public function activeQuery(int $sellerId): Builder;

    public function settledQuery(int $sellerId): Builder;

    /**
     * Delivered orders for one store — the only rows an earnings screen may
     * count, because OrderStatus::isPayoutEligible() says delivered is the one
     * status the marketplace owes money on. Newest delivery first.
     */
    public function earningsQuery(int $sellerId): Builder;

    /**
     * The same rows summed. $from and $to are instants, already in UTC: the
     * caller owns the calendar, because an IST month is not a UTC month.
     */
    public function earningsTotals(
        int $sellerId,
        ?DateTimeInterface $from = null,
        ?DateTimeInterface $to = null,
    ): EarningsTotals;

    /**
     * This store's delivered orders inside one window, paid online, that no
     * settlement has claimed yet — the rows BuildSettlementAction turns into
     * payout lines. A COD order is never one: the store holds that cash.
     *
     * $from and $to are instants, already in UTC: SettlementPeriod owns the
     * calendar, for the same reason earningsTotals() does not.
     */
    public function unsettledDeliveredQuery(
        int $sellerId,
        DateTimeInterface $from,
        DateTimeInterface $to,
    ): Builder;

    /** @return array<string, int> status value => count, for list filter badges */
    public function countsByStatus(): array;

    /** Orders waiting on this store's decision — the seller sidebar badge. */
    public function awaitingSellerCount(int $sellerId): int;

    /** Whether this store has ever had an order, whatever became of it. */
    public function existsForSeller(int $sellerId): bool;

    /** Accepted through dispatched: what the store still owes a customer. */
    public function liveCountForSeller(int $sellerId): int;

    /**
     * This store's latest placed orders, newest first, customer loaded — the
     * seller dashboard's recent-orders card.
     *
     * @return Collection<int, Order>
     */
    public function recentForSeller(int $sellerId, int $limit = 5): Collection;

    /**
     * Orders this store received inside one window. Bounds are on the same IST
     * wall clock placed_at is written in (see App\Support\IstDate).
     */
    public function placedCountForSeller(int $sellerId, DateTimeInterface $from, DateTimeInterface $to): int;
}
