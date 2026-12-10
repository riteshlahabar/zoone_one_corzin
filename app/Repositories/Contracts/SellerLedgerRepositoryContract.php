<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Support\Money;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Builder;

/**
 * Wallet ledger queries. Seller screens call only the *ForSeller methods,
 * with the id from CurrentStore; query() spans every store and is admin-only.
 */
interface SellerLedgerRepositoryContract
{
    public function queryForSeller(int $sellerId): Builder;

    /** Every store's entries, for the admin ledger. */
    public function query(): Builder;

    /** Credits minus debits. Negative means the store owes ZooneOne. */
    public function balance(int $sellerId): Money;

    /** Sum of this store's earnings still on hold (inside the return window). */
    public function onHold(int $sellerId): Money;

    /**
     * Held entries whose release time has passed and whose order has no
     * refund request awaiting a decision — every store, for the release job.
     */
    public function releasableQuery(DateTimeInterface $now): Builder;
}
