<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\SellerBankAccount;
use App\Repositories\Contracts\SellerBankAccountRepositoryContract;
use Illuminate\Database\Eloquent\Builder;

final class SellerBankAccountRepository implements SellerBankAccountRepositoryContract
{
    public function findForSeller(int $sellerId): ?SellerBankAccount
    {
        return SellerBankAccount::query()->where('seller_id', $sellerId)->first();
    }

    public function query(): Builder
    {
        return SellerBankAccount::query()->with(['seller:id,store_name', 'verifiedBy:id,name']);
    }

    public function find(int $id): ?SellerBankAccount
    {
        return SellerBankAccount::query()->with('seller:id,store_name')->find($id);
    }
}
