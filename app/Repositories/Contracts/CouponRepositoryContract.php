<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Models\Coupon;
use App\Models\CouponRedemption;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * Seller coupon queries. Seller screens call only the *ForSeller methods, and
 * the customer side looks a code up only inside the basket's own store, so a
 * code from store A can never match store B. adminQuery() and find() are
 * unscoped and admin-only.
 */
interface CouponRepositoryContract
{
    public function queryForSeller(int $sellerId): Builder;

    public function findForSeller(int $id, int $sellerId): ?Coupon;

    public function findByCodeForSeller(string $code, int $sellerId): ?Coupon;

    /** The store's coupons a customer could use right now: the "Available offers" list. */
    public function liveForSeller(int $sellerId, DateTimeInterface $now): Collection;

    /** Re-reads the coupon with a row lock, inside the caller's transaction. */
    public function lockForRedemption(int $id): ?Coupon;

    /** Raises used_count by one only while under usage_limit, in one UPDATE. */
    public function takeUse(int $couponId): bool;

    /** Lowers used_count by one, never below zero. */
    public function giveBackUse(int $couponId): void;

    public function activeRedemptionForOrder(int $orderId): ?CouponRedemption;

    /** Unreleased redemptions of this coupon by this customer. */
    public function activeRedemptionCount(int $couponId, int $customerId): int;

    /** Whether the customer already has a standing (not cancelled/rejected) order here. */
    public function customerHasOrderedAt(int $customerId, int $sellerId): bool;

    public function adminQuery(): Builder;

    public function find(int $id): ?Coupon;
}
