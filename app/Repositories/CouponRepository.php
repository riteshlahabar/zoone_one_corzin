<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Enums\OrderStatus;
use App\Models\Coupon;
use App\Models\CouponRedemption;
use App\Models\Order;
use App\Repositories\Contracts\CouponRepositoryContract;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

final class CouponRepository implements CouponRepositoryContract
{
    public function queryForSeller(int $sellerId): Builder
    {
        return Coupon::query()->where('seller_id', $sellerId);
    }

    public function findForSeller(int $id, int $sellerId): ?Coupon
    {
        return $this->queryForSeller($sellerId)->whereKey($id)->first();
    }

    public function findByCodeForSeller(string $code, int $sellerId): ?Coupon
    {
        return $this->queryForSeller($sellerId)
            ->where('code', strtoupper(trim($code)))
            ->first();
    }

    public function liveForSeller(int $sellerId, DateTimeInterface $now): Collection
    {
        return $this->queryForSeller($sellerId)
            ->where('is_active', true)
            ->whereNull('blocked_at')
            ->where('starts_at', '<=', $now)
            ->where('ends_at', '>=', $now)
            ->where(fn (Builder $q) => $q->whereNull('usage_limit')->orWhereColumn('used_count', '<', 'usage_limit'))
            ->orderBy('min_order_paise')
            ->limit(10)
            ->get();
    }

    public function lockForRedemption(int $id): ?Coupon
    {
        return Coupon::query()->whereKey($id)->lockForUpdate()->first();
    }

    public function takeUse(int $couponId): bool
    {
        return Coupon::query()
            ->whereKey($couponId)
            ->where(fn (Builder $q) => $q->whereNull('usage_limit')->orWhereColumn('used_count', '<', 'usage_limit'))
            ->increment('used_count') === 1;
    }

    public function giveBackUse(int $couponId): void
    {
        Coupon::query()->whereKey($couponId)->where('used_count', '>', 0)->decrement('used_count');
    }

    public function activeRedemptionForOrder(int $orderId): ?CouponRedemption
    {
        return CouponRedemption::query()
            ->where('order_id', $orderId)
            ->whereNull('released_at')
            ->first();
    }

    public function activeRedemptionCount(int $couponId, int $customerId): int
    {
        return CouponRedemption::query()
            ->where('coupon_id', $couponId)
            ->where('customer_id', $customerId)
            ->whereNull('released_at')
            ->count();
    }

    public function customerHasOrderedAt(int $customerId, int $sellerId): bool
    {
        return Order::query()
            ->where('customer_id', $customerId)
            ->where('seller_id', $sellerId)
            ->whereNotIn('status', [OrderStatus::Cancelled->value, OrderStatus::Rejected->value])
            ->exists();
    }

    public function adminQuery(): Builder
    {
        return Coupon::query()->with('seller');
    }

    public function find(int $id): ?Coupon
    {
        return Coupon::query()->find($id);
    }
}
