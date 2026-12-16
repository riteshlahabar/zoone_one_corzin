<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Enums\SubscriptionStatus;
use App\Models\SellerSubscription;
use App\Models\SubscriptionCoupon;
use App\Repositories\Contracts\SubscriptionCouponRepositoryContract;
use Illuminate\Database\Eloquent\Builder;

final class SubscriptionCouponRepository implements SubscriptionCouponRepositoryContract
{
    public function listQuery(): Builder
    {
        return SubscriptionCoupon::query()->with('plans:id,name')->withCount('redemptions as uses_count');
    }

    public function usesQuery(int $couponId): Builder
    {
        return $this->paidWith($couponId)
            ->with('seller:id,seller_account_id,store_name,city')
            ->withMax('couponRedemption as coupon_used_at', 'created_at')
            ->withCasts(['coupon_used_at' => 'datetime']);
    }

    public function find(int $id): ?SubscriptionCoupon
    {
        return SubscriptionCoupon::query()->find($id);
    }

    public function findByCode(string $code): ?SubscriptionCoupon
    {
        return SubscriptionCoupon::query()->where('code', strtoupper(trim($code)))->first();
    }

    public function lock(int $id): ?SubscriptionCoupon
    {
        return SubscriptionCoupon::query()->whereKey($id)->lockForUpdate()->first();
    }

    public function usedCount(int $couponId, ?int $accountId = null): int
    {
        return $this->ofAccount($this->paidWith($couponId), $accountId)->count();
    }

    public function heldCount(int $couponId, ?int $exceptRequestId = null, ?int $accountId = null): int
    {
        $held = SellerSubscription::query()
            ->where('subscription_coupon_id', $couponId)
            ->where('status', SubscriptionStatus::Pending->value)
            ->when($exceptRequestId !== null, fn (Builder $q) => $q->whereKeyNot($exceptRequestId))
            ->where(fn (Builder $q) => $q->where('coupon_held_until', '>', now())->orWhereNotNull('payment_reference'));

        return $this->ofAccount($held, $accountId)->count();
    }

    /** @return Builder<SellerSubscription> */
    private function paidWith(int $couponId): Builder
    {
        return SellerSubscription::query()
            ->whereHas('couponRedemption', fn (Builder $q) => $q->where('subscription_coupon_id', $couponId));
    }

    private function ofAccount(Builder $query, ?int $accountId): Builder
    {
        return $query->when($accountId !== null, fn (Builder $q) => $q
            ->whereHas('seller', fn (Builder $store) => $store->where('seller_account_id', $accountId)));
    }
}
