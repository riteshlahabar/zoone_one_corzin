<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Enums\BusinessType;
use App\Enums\CouponType;
use App\Models\Coupon;
use App\Models\Seller;
use App\Repositories\Concerns\FiltersLiveCoupons;
use App\Repositories\Concerns\MatchesSearchWords;
use App\Repositories\Contracts\OfferRepositoryContract;
use Carbon\CarbonImmutable;
use Closure;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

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
    use FiltersLiveCoupons;
    use MatchesSearchWords;

    /** Discount as basis points of the order (percent × 100), as one SQL expression. */
    private const DISCOUNT_BPS = 'CASE WHEN coupons.type = ? THEN coupons.percent_off * 100 '
        .'WHEN coupons.min_order > 0 '
        .'THEN (coupons.flat_off * 10000) / coupons.min_order ELSE 0 END';

    public function liveOffersQuery(array $filters, string $sort, ?array $sellerIds, DateTimeInterface $now): Builder
    {
        $query = $this->visible($sellerIds, $now)->with('seller.category');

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
            ->with('seller.category')
            ->whereKey($id)
            ->first();
    }

    public function liveForStore(int $sellerId, DateTimeInterface $now): Collection
    {
        return $this->bestFirst([$sellerId], $now);
    }

    public function bestForStores(array $sellerIds, DateTimeInterface $now): Collection
    {
        return $sellerIds === []
            ? new Collection
            : $this->bestFirst($sellerIds, $now)->unique('seller_id')->keyBy('seller_id');
    }

    /** @param  list<int>  $sellerIds */
    private function bestFirst(array $sellerIds, DateTimeInterface $now): Collection
    {
        // The caller already holds the stores, so they are not loaded again.
        return $this->liveOffersQuery([], 'discount', $sellerIds, $now)->setEagerLoads([])->get();
    }

    /** Live coupons of trading stores, narrowed to $sellerIds when a location is set. */
    private function visible(?array $sellerIds, DateTimeInterface $now): Builder
    {
        $stores = $sellerIds === null
            ? Seller::query()->trading()->select('sellers.id')
            : array_map('intval', $sellerIds);

        return $this->live(Coupon::query()->select('coupons.*')->whereIn('seller_id', $stores), $now);
    }

    /** @param  array{search?: string, business_type?: string, deal?: string}  $filters */
    private function applyFilters(Builder $query, array $filters, DateTimeInterface $now): void
    {
        $search = trim((string) ($filters['search'] ?? ''));
        $vertical = BusinessType::tryFrom((string) ($filters['business_type'] ?? ''));

        if ($search !== '') {
            $this->whereEveryWord($query, $search, ['title'], fn (Builder $any, Closure $match) => $any
                ->orWhereHas('seller', fn (Builder $s) => $s->where(fn (Builder $name) => $match($name, 'store_name'))));
        }

        if ($vertical !== null) {
            $query->whereHas('seller', fn (Builder $s) => $s->ofBusinessType($vertical));
        }

        match ((string) ($filters['deal'] ?? '')) {
            // Usable on a small basket: the minimum order is ₹499 or less.
            'under499' => $query->where('min_order', '<=', 499),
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
