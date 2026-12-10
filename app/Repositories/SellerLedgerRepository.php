<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Enums\LedgerDirection;
use App\Models\SellerLedgerEntry;
use App\Repositories\Contracts\SellerLedgerRepositoryContract;
use App\Support\Money;
use Illuminate\Database\Eloquent\Builder;

final class SellerLedgerRepository implements SellerLedgerRepositoryContract
{
    public function queryForSeller(int $sellerId): Builder
    {
        return SellerLedgerEntry::query()
            ->where('seller_id', $sellerId)
            ->with('order:id,order_number');
    }

    public function query(): Builder
    {
        return SellerLedgerEntry::query()
            ->with(['seller:id,store_name', 'order:id,order_number', 'createdBy:id,name']);
    }

    public function balance(int $sellerId): Money
    {
        $credits = (int) SellerLedgerEntry::query()
            ->where('seller_id', $sellerId)
            ->where('direction', LedgerDirection::Credit->value)
            ->sum('amount_paise');

        $debits = (int) SellerLedgerEntry::query()
            ->where('seller_id', $sellerId)
            ->where('direction', LedgerDirection::Debit->value)
            ->sum('amount_paise');

        return Money::fromPaise($credits - $debits);
    }
}
