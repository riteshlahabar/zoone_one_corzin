<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Models\Payout;
use App\Support\Money;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Settlement queries. The admin ledger and the statement screen depend on this
 * interface, never on the concrete repository.
 *
 * Every method here is unscoped: a settlement is the marketplace's own record
 * of money it sent, and only the admin console reads it. A seller sees its own
 * earnings through OrderRepository::earningsQuery(), which takes a store id —
 * a seller screen calling anything on this contract would be reading every
 * store's payouts.
 */
interface PayoutRepositoryContract
{
    /** The ledger: every settlement ever built, for the list to sort and filter. */
    public function ledgerQuery(): Builder;

    public function find(int $id): ?Payout;

    /**
     * One settlement with its store and every line, each line with the order
     * it settled, for the statement screen in one trip.
     */
    public function findForStatement(int $id): ?Payout;

    /** The lines of one settlement, as a query the kit can paginate and export. */
    public function lineQuery(int $payoutId): Builder;

    /**
     * Stores with at least one delivered order no settlement has claimed —
     * the only stores a settlement run has anything to build for.
     *
     * @return array<int, string> seller id => store name
     */
    public function settleableStoreOptions(): array;

    /** Settlements built and not yet paid — the run's own queue, and the badge. */
    public function pendingCount(): int;

    /** What is owed across every pending settlement, for the ledger header. */
    public function pendingTotal(): Money;

    /**
     * The settlements that have waited longest to be paid, store loaded.
     *
     * @return Collection<int, Payout>
     */
    public function oldestPending(int $limit): Collection;

    /**
     * What is owed to one store across its pending settlements. Scoped by the
     * id passed in; the wallet subtracts it so a withdrawal never claims money
     * a built settlement is about to send.
     */
    public function pendingTotalForSeller(int $sellerId): Money;
}
