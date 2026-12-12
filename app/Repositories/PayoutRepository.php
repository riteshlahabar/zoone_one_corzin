<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\Payout;
use App\Models\PayoutLine;
use App\Models\Seller;
use App\Repositories\Contracts\PayoutRepositoryContract;
use App\Support\Money;
use App\Support\RefundWindow;
use Illuminate\Database\Eloquent\Builder;

final class PayoutRepository implements PayoutRepositoryContract
{
    public function ledgerQuery(): Builder
    {
        return Payout::query()->with(['seller:id,seller_account_id,is_published,store_name', 'paidBy:id,name']);
    }

    public function find(int $id): ?Payout
    {
        return Payout::query()->find($id);
    }

    public function findForStatement(int $id): ?Payout
    {
        return Payout::query()
            ->with([
                'seller:id,seller_account_id,is_published,store_name,phone,city',
                'paidBy:id,name',
                // The lines and the order each one settled: a statement has to
                // name the orders, and the store will quote those numbers back.
                'lines.order:id,order_number,delivered_at,delivery_type',
            ])
            ->find($id);
    }

    public function lineQuery(int $payoutId): Builder
    {
        return PayoutLine::query()
            ->where('payout_id', $payoutId)
            ->with(['order:id,order_number,delivered_at', 'booking:id,reference,completed_at']);
    }

    public function settleableStoreOptions(): array
    {
        return Seller::query()
            ->whereHas('orders', fn (Builder $q) => $q
                ->payoutEligible()
                ->whereDoesntHave('payoutLine')
                ->clearOfReturnWindow((new RefundWindow)->deliveredBefore()))
            ->orderBy('store_name')
            ->pluck('store_name', 'id')
            ->all();
    }

    public function pendingCount(): int
    {
        return Payout::query()->pending()->count();
    }

    public function pendingTotal(): Money
    {
        return Money::fromDecimal(Payout::query()->pending()->sum('net') ?? 0);
    }

    public function pendingTotalForSeller(int $sellerId): Money
    {
        return Money::fromDecimal(Payout::query()->pending()->forSeller($sellerId)->sum('net') ?? 0);
    }
}
