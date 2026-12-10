<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Support\Money;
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
}
