<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Enums\BookingStatus;
use App\Enums\CouponAppliesTo;
use App\Enums\LodgingBookingStatus;
use App\Enums\OrderStatus;
use App\Enums\SellerStatus;
use App\Models\Booking;
use App\Models\Coupon;
use App\Models\CouponRedemption;
use App\Models\LodgingBooking;
use App\Models\Order;
use App\Models\Seller;
use App\Repositories\Concerns\FiltersLiveCoupons;
use App\Repositories\Contracts\CouponRepositoryContract;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

final class CouponRepository implements CouponRepositoryContract
{
    use FiltersLiveCoupons;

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

    public function existsForSeller(int $sellerId): bool
    {
        return $this->queryForSeller($sellerId)->exists();
    }

    public function liveForSeller(int $sellerId, DateTimeInterface $now, ?CouponAppliesTo $use = null): Collection
    {
        return $this->live(Coupon::query()->where('seller_id', $sellerId), $now)
            ->when($use !== null, fn (Builder $q) => $q->whereIn('applies_to', [$use->value, CouponAppliesTo::Both->value]))
            ->orderBy('min_order')
            ->limit(10)
            ->get();
    }

    public function liveForSellers(array $sellerIds, DateTimeInterface $now): Collection
    {
        if ($sellerIds === []) {
            return new Collection;
        }

        return $this->live(Coupon::query()->whereIn('seller_id', array_map('intval', $sellerIds)), $now)
            ->with('seller')
            ->orderBy('ends_at')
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

    public function activeRedemptionFor(Order|Booking|LodgingBooking $source): ?CouponRedemption
    {
        return CouponRedemption::query()
            ->where(match (true) {
                $source instanceof Order => 'order_id',
                $source instanceof Booking => 'booking_id',
                default => 'lodging_booking_id',
            }, (int) $source->id)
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

    public function allUses(int $couponId): array
    {
        $uses = CouponRedemption::query()->where('coupon_id', $couponId);

        return [
            'orders' => (clone $uses)->whereNotNull('order_id')->count(),
            'bookings' => (clone $uses)->where(fn (Builder $any) => $any->whereNotNull('booking_id')->orWhereNotNull('lodging_booking_id'))->count(),
        ];
    }

    public function customerHasOrderedAt(int $customerId, int $sellerId): bool
    {
        return Order::query()
            ->where('customer_id', $customerId)
            ->where('seller_id', $sellerId)
            ->whereNotIn('status', [OrderStatus::Cancelled->value, OrderStatus::Rejected->value])
            ->exists();
    }

    public function customerHasBookedAt(int $customerId, int $sellerId): bool
    {
        return Booking::query()
            ->where('customer_id', $customerId)
            ->where('seller_id', $sellerId)
            ->whereNotIn('status', [BookingStatus::Cancelled->value, BookingStatus::Declined->value])
            ->exists()
            || $this->customerHasStayAt($customerId, $sellerId);
    }

    /** A request the lodge never answered does not count: it has expired and is refunded. */
    private function customerHasStayAt(int $customerId, int $sellerId): bool
    {
        return LodgingBooking::query()
            ->where('customer_id', $customerId)
            ->where('seller_id', $sellerId)
            ->whereNotIn('status', [LodgingBookingStatus::Cancelled->value, LodgingBookingStatus::Rejected->value])
            ->where(fn (Builder $standing) => $standing
                ->where('status', '!=', LodgingBookingStatus::Requested->value)
                ->orWhere(fn (Builder $waiting) => $waiting->beforeCheckIn()))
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

    public function storeOptions(): array
    {
        return Seller::query()
            ->approved()
            ->whereHas('account', fn (Builder $account) => $account->where('status', SellerStatus::Approved->value))
            ->orderBy('store_name')
            ->pluck('store_name', 'id')
            ->all();
    }
}
