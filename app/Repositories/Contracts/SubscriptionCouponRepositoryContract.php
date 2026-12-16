<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Models\SellerSubscription;
use App\Models\SubscriptionCoupon;
use Illuminate\Database\Eloquent\Builder;

/** Queries for plan coupons: ZooneOne's discounts for sellers on subscription plans. */
interface SubscriptionCouponRepositoryContract
{
    /** @return Builder<SubscriptionCoupon> every coupon with its plans and uses_count */
    public function listQuery(): Builder;

    /** @return Builder<SellerSubscription> the plans paid with this coupon, with coupon_used_at */
    public function usesQuery(int $couponId): Builder;

    public function find(int $id): ?SubscriptionCoupon;

    public function findByCode(string $code): ?SubscriptionCoupon;

    /** The row, locked until the caller's transaction ends. */
    public function lock(int $id): ?SubscriptionCoupon;

    /** Plans paid with the coupon, by everyone or by one seller account. */
    public function usedCount(int $couponId, ?int $accountId = null): int;

    /**
     * Uses kept aside by unpaid requests: one being paid online now, or one
     * paid by bank transfer and waiting for ZooneOne's check.
     */
    public function heldCount(int $couponId, ?int $exceptRequestId = null, ?int $accountId = null): int;
}
