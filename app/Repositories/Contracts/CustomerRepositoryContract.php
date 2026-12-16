<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * Customer account queries, for the admin console only.
 *
 * Every method is scoped to UserRole::Customer, so neither screen can show or
 * change a seller or an administrator by posting another account's id — the
 * role is part of the query rather than a check afterwards.
 */
interface CustomerRepositoryContract
{
    /**
     * Customer accounts for the list, carrying the two figures the screen
     * shows per row: how many orders the account has placed and what its
     * delivered orders came to. Both are aggregates, so the list stays one
     * query however many rows it draws.
     */
    public function listQuery(): Builder;

    /** One customer account. Null for any id that is not a customer's. */
    public function find(int $id): ?User;
}
