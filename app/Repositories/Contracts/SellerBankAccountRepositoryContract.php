<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Models\SellerBankAccount;
use Illuminate\Database\Eloquent\Builder;

/**
 * Bank account queries. findForSeller() takes the id from CurrentStore;
 * query() and find() are unscoped and admin-only.
 */
interface SellerBankAccountRepositoryContract
{
    public function findForSeller(int $sellerId): ?SellerBankAccount;

    public function query(): Builder;

    public function find(int $id): ?SellerBankAccount;
}
