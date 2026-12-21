<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Models\SellerStaff;
use Illuminate\Database\Eloquent\Builder;

/** Staff users of seller accounts. Every list and lookup by id is scoped to one account. */
interface SellerStaffRepositoryContract
{
    /**
     * The account's staff with the login's name, email, phone and is_active
     * selected onto each row, so a table can sort by them.
     *
     * @return Builder<SellerStaff>
     */
    public function queryForAccount(int $accountId): Builder;

    /** Null when the id belongs to another account. */
    public function findForAccount(int $id, int $accountId): ?SellerStaff;

    /** The staff row behind a login, with its shops, account and the account's owner. */
    public function forUser(int $userId): ?SellerStaff;

    /** Whether an order, listing or account history names this user, so its row must stay. */
    public function hasHistory(int $userId): bool;
}
