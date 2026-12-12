<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\Seller;
use App\Models\SellerBankAccount;
use App\Repositories\Contracts\SellerBankAccountRepositoryContract;
use Illuminate\Database\Eloquent\Builder;

final class SellerBankAccountRepository implements SellerBankAccountRepositoryContract
{
    public function findForSeller(int $sellerId): ?SellerBankAccount
    {
        // One bank account per seller account, shared by all of its stores.
        return SellerBankAccount::query()
            ->where('seller_account_id', Seller::query()->whereKey($sellerId)->select('seller_account_id'))
            ->first();
    }

    public function query(): Builder
    {
        return SellerBankAccount::query()->with(['account.owner:id,name', 'account.stores:id,seller_account_id,store_name', 'verifiedBy:id,name']);
    }

    public function find(int $id): ?SellerBankAccount
    {
        return SellerBankAccount::query()->with(['account.owner:id,name', 'account.stores:id,seller_account_id,store_name'])->find($id);
    }
}
