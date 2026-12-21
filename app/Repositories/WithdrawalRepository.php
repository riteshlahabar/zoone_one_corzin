<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Enums\WithdrawalStatus;
use App\Models\WithdrawalRequest;
use App\Repositories\Contracts\WithdrawalRepositoryContract;
use App\Support\Money;
use Illuminate\Database\Eloquent\Builder;

final class WithdrawalRepository implements WithdrawalRepositoryContract
{
    public function queryForSeller(int $sellerId): Builder
    {
        return WithdrawalRequest::query()->where('seller_id', $sellerId);
    }

    public function query(): Builder
    {
        return WithdrawalRequest::query()->with(['seller:id,seller_account_id,is_published,store_name', 'decidedBy:id,name']);
    }

    public function find(int $id): ?WithdrawalRequest
    {
        return WithdrawalRequest::query()->with('seller:id,seller_account_id,is_published,store_name')->find($id);
    }

    public function pendingTotalForSeller(int $sellerId): Money
    {
        return Money::fromDecimal(WithdrawalRequest::query()
            ->where('seller_id', $sellerId)
            ->where('status', WithdrawalStatus::Pending->value)
            ->sum('amount') ?? 0);
    }

    public function pendingTotal(): Money
    {
        return Money::fromDecimal(WithdrawalRequest::query()->where('status', WithdrawalStatus::Pending->value)->sum('amount') ?? 0);
    }

    public function pendingCount(): int
    {
        return WithdrawalRequest::query()->where('status', WithdrawalStatus::Pending->value)->count();
    }
}
