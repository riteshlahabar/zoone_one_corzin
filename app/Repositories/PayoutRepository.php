<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Payout;
use App\Models\PayoutLine;
use App\Models\Seller;
use App\Repositories\Contracts\PayoutRepositoryContract;
use App\Support\Money;
use App\Support\RefundWindow;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

final class PayoutRepository implements PayoutRepositoryContract
{
    public function ledgerQuery(): Builder
    {
        return Payout::query()
            ->with(['seller:id,seller_account_id,is_published,store_name', 'paidBy:id,name'])
            // orders_count is every line; the list shows orders and bookings apart.
            ->withCount([
                'lines as order_lines_count' => fn (Builder $q) => $q->whereNull('booking_id'),
                'lines as booking_lines_count' => fn (Builder $q) => $q->whereNotNull('booking_id'),
            ]);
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
            ->where(fn (Builder $store) => $store
                ->whereHas('orders', fn (Builder $q) => $q
                    ->payoutEligible()
                    ->creditedToWallet()
                    ->whereDoesntHave('payoutLine')
                    ->clearOfReturnWindow((new RefundWindow)->deliveredBefore()))
                // Completed service bookings are settled too (requirement 9.3).
                ->orWhereIn('id', Booking::query()
                    ->where('status', BookingStatus::Completed->value)
                    ->creditedToWallet()
                    ->whereNotIn('id', PayoutLine::query()->whereNotNull('booking_id')->select('booking_id'))
                    ->select('seller_id')))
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

    public function oldestPending(int $limit): Collection
    {
        return Payout::query()
            ->pending()
            ->with('seller:id,seller_account_id,is_published,store_name')
            ->oldest('created_at')
            ->oldest('id')
            ->limit($limit)
            ->get();
    }

    public function pendingTotalForSeller(int $sellerId): Money
    {
        return Money::fromDecimal(Payout::query()->pending()->forSeller($sellerId)->sum('net') ?? 0);
    }
}
