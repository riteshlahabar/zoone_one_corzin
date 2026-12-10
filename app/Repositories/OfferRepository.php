<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Enums\CouponType;
use App\Models\Coupon;
use App\Models\Seller;
use App\Repositories\Contracts\OfferRepositoryContract;
use Carbon\CarbonImmutable;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Builder;

/**
 * Live seller coupons for the storefront Offers pages. See the contract.
 *
 * "Highest discount" and "50% off or more" compare percent and flat coupons
 * on one scale: a percent coupon by its percentage, a flat coupon by what it
 * takes off its own minimum order (₹100 off ₹400 = 25%). A flat coupon with
 * no minimum has no such ratio and ranks last. The SQL below is static — no
 * value is ever written into it; every value is bound.
 */
final class OfferRepository implements OfferRepositoryContract
{
    /** Discount as basis points of the order (percent × 100), as one SQL expression. */
    private const DISCOUNT_BPS = 'CASE WHEN coupons.type = ? THEN coupons.percent_off * 100 '
        .'WHEN coupons.min_order_paise > 0 '
        .'THEN (coupons.flat_off_paise * 10000) / coupons.min_order_paise ELSE 0 END';

    public function liveOffersQuery(array $filters, string $sort, ?array $sellerIds, DateTimeInterface $now): Builder
    {
        $query = $this->visible($sellerIds, $now)->with('seller.superCategory');

        $this->applyFilters($query, $filters, $now);

        return match (array_key_exists($sort, self::SORTS) ? $sort : 'featured') {
            'discount' => $query->orderByRaw(self::DISCOUNT_BPS.' DESC', [CouponType::Percent->value])
                ->orderByDesc('coupons.id'),
            'ending' => $query->orderBy('ends_at')->orderBy('coupons.id'),
            default => $query->orderByDesc('coupons.created_at')->orderByDesc('coupons.id'),
        };
    }

    public function findLiveOffer(int $id, ?array $sellerIds, DateTimeInterface $now): ?Coupon
    {
        return $this->visible($sellerIds, $now)
            ->with('seller.superCategory')
            ->whereKey($id)
            ->first();
    }

    /** Live coupons of trading stores, narrowed to $sellerIds when a location is set. */
    private function visible(?array $sellerIds, DateTimeInterface $now): Builder
    {
        $stores = $sellerIds === null
            ? Seller::query()->trading()->select('sellers.id')
            : array_map('intval', $sellerIds);

        return Coupon::query()
            ->select('coupons.*')
            ->whereIn('seller_id', $stores)
            ->where('is_active', true)
            ->whereNull('blocked_at')
            ->where('starts_at', '<=', $now)
            ->where('ends_at', '>=', $now)
            ->where(fn (Builder $q) => $q->whereNull('usage_limit')->orWhereColumn('used_count', '<', 'usage_limit'));
    }

    /** @param  array{search?: string, super_category_id?: int, deal?: string}  $filters */
    private function applyFilters(Builder $query, array $filters, DateTimeInterface $now): void
    {
        $search = trim((string) ($filters['search'] ?? ''));
        $vertical = (int) ($filters['super_category_id'] ?? 0);

        if ($search !== '') {
            $like = '%'.addcslashes($search, '%_\\').'%';
            $query->where(fn (Builder $q) => $q
                ->where('title', 'like', $like)
                ->orWhereHas('seller', fn (Builder $s) => $s->where('store_name', 'like', $like)));
        }

        if ($vertical > 0) {
            $query->whereHas('seller', fn (Builder $s) => $s->where('super_category_id', $vertical));
        }

        match ((string) ($filters['deal'] ?? '')) {
            // Usable on a small basket: the minimum order is ₹499 or less.
            'under499' => $query->where('min_order_paise', '<=', 49900),
            'half' => $query->whereRaw(self::DISCOUNT_BPS.' >= 5000', [CouponType::Percent->value]),
            'ending' => $query->where(
                'ends_at',
                '<=',
                CarbonImmutable::instance($now)->addDays(self::ENDING_SOON_DAYS),
            ),
            default => null,
        };
    }
}
