<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Enums\CouponAppliesTo;
use App\Models\Booking;
use App\Models\Coupon;
use App\Models\CouponRedemption;
use App\Models\LodgingBooking;
use App\Models\Order;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * Seller coupon queries. Seller screens call only the *ForSeller methods, and
 * the customer side looks a code up only inside the basket's or booking's own
 * store, so a code from store A can never match store B. adminQuery(),
 * find() and storeOptions() are unscoped and admin-only.
 */
interface CouponRepositoryContract
{
    public function queryForSeller(int $sellerId): Builder;

    public function findForSeller(int $id, int $sellerId): ?Coupon;

    public function findByCodeForSeller(string $code, int $sellerId): ?Coupon;

    /** Whether the store has any coupon, whatever its state and whoever made it. */
    public function existsForSeller(int $sellerId): bool;

    /** The store's coupons usable right now (optionally for one use): "Available offers". */
    public function liveForSeller(int $sellerId, DateTimeInterface $now, ?CouponAppliesTo $use = null): Collection;

    /**
     * Currently valid coupons across several stores, with their seller —
     * for an Offers & Deals listing.
     *
     * @param  list<int>  $sellerIds
     */
    public function liveForSellers(array $sellerIds, DateTimeInterface $now): Collection;

    /** Re-reads the coupon with a row lock, inside the caller's transaction. */
    public function lockForRedemption(int $id): ?Coupon;

    /** Raises used_count by one only while under usage_limit, in one UPDATE. */
    public function takeUse(int $couponId): bool;

    /** Lowers used_count by one, never below zero. */
    public function giveBackUse(int $couponId): void;

    /** The unreleased redemption for this order or booking, if any. */
    public function activeRedemptionFor(Order|Booking|LodgingBooking $source): ?CouponRedemption;

    /** Unreleased redemptions of this coupon by this customer (orders and bookings). */
    public function activeRedemptionCount(int $couponId, int $customerId): int;

    /**
     * How many orders and bookings (services and stays) ever used this coupon, released (cancelled) ones included.
     *
     * @return array{orders: int, bookings: int}
     */
    public function allUses(int $couponId): array;

    /** Whether the customer already has a standing (not cancelled/rejected) order here. */
    public function customerHasOrderedAt(int $customerId, int $sellerId): bool;

    /** Whether the customer already has a standing (not cancelled, declined or expired) booking here, of a service or a stay. */
    public function customerHasBookedAt(int $customerId, int $sellerId): bool;

    public function adminQuery(): Builder;

    public function find(int $id): ?Coupon;

    /** @return array<int, string> id => name of every approved store of an approved seller, for the admin's coupon form. */
    public function storeOptions(): array;
}
