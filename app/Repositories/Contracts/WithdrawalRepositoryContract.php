<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Models\WithdrawalRequest;
use App\Support\Money;
use Illuminate\Database\Eloquent\Builder;

/**
 * Withdrawal request queries. Seller screens call only the *ForSeller
 * methods; query() and find() are unscoped and admin-only.
 */
interface WithdrawalRepositoryContract
{
    public function queryForSeller(int $sellerId): Builder;

    public function query(): Builder;

    public function find(int $id): ?WithdrawalRequest;

    /** Requested and not yet decided — already spoken for in the balance. */
    public function pendingTotalForSeller(int $sellerId): Money;

    /** Asked for across every store and not yet decided. Admin only. */
    public function pendingTotal(): Money;

    public function pendingCount(): int;
}
