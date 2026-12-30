<?php

declare(strict_types=1);

namespace App\Repositories\Concerns;

use App\Enums\BusinessType;
use App\Enums\CoverageLevel;
use App\Enums\DeliveryType;
use App\Enums\SellerStatus;
use App\Models\Category;
use App\Models\SellerCoverage;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\DB;

/**
 * The one statement of "this store sells to that pincode":
 *
 *   its own shop pincode  OR
 *   for a store that delivers or takes bookings: all India, or a coverage row
 *   for the pincode's state, its city (in that state), or the pincode itself  OR
 *   for a pickup-only store: a pincode of the same city and state as the shop's.
 *
 * A pickup-only store's saved areas are left alone and not read, so they count
 * again when it delivers. Its city is what the `pincodes` table says of the
 * shop's pincode, never the address the seller typed.
 *
 * Written twice only because SQL needs two shapes of it: against literal
 * values (the storefront, one pincode) and against the `pincodes` table's
 * columns (the admin list, every pincode at once). Both are plain builder
 * calls on indexed equality — no raw SQL, nothing interpolated.
 */
trait MatchesSalesCoverage
{
    private function whereCovers(Builder $sellers, string $pincode, ?string $city, ?string $state): void
    {
        $rows = SellerCoverage::query()
            ->select('seller_id')
            ->where(function (Builder $match) use ($pincode, $city, $state): void {
                $match->where(fn (Builder $r) => $r
                    ->where('level', CoverageLevel::Pincode->value)->where('pincode', $pincode));

                if ($state === null) {
                    return;
                }

                $match->orWhere(fn (Builder $r) => $r
                    ->where('level', CoverageLevel::State->value)->where('state', $state));

                if ($city !== null) {
                    $match->orWhere(fn (Builder $r) => $r
                        ->where('level', CoverageLevel::City->value)
                        ->where('state', $state)->where('city', $city));
                }
            });

        $sellers->getQuery()->where(fn (QueryBuilder $q) => $q
            ->where('sellers.pincode', $pincode)
            ->orWhere(fn (QueryBuilder $areas) => $areas
                ->whereNot(fn (QueryBuilder $p) => $this->wherePickupOnly($p))
                ->where(fn (QueryBuilder $any) => $any
                    ->where('sellers.covers_all_india', true)
                    ->orWhereIn('sellers.id', $rows)))
            // A pincode not in the list has no city to share.
            ->when($city !== null && $state !== null, fn (QueryBuilder $known) => $known
                ->orWhere(fn (QueryBuilder $pickup) => $pickup
                    ->where(fn (QueryBuilder $p) => $this->wherePickupOnly($p))
                    ->whereExists($this->shopPlace()
                        ->where('shop_places.state', $state)
                        ->where('shop_places.city', $city)))));
    }

    /**
     * Approved stores covering the `pincodes` row of the outer query — a
     * correlated subquery, for a count or an exists on the admin list.
     */
    private function approvedSellersCoveringPincodeRow(): QueryBuilder
    {
        return DB::table('sellers')
            ->where('sellers.status', SellerStatus::Approved->value)
            ->where(fn (QueryBuilder $q) => $q
                ->whereColumn('sellers.pincode', 'pincodes.pincode')
                ->orWhere(fn (QueryBuilder $areas) => $areas
                    ->whereNot(fn (QueryBuilder $p) => $this->wherePickupOnly($p))
                    ->where(fn (QueryBuilder $any) => $any
                        ->where('sellers.covers_all_india', true)
                        ->orWhereExists(fn (QueryBuilder $e) => $this->coverageRowOfPincodeRow($e))))
                ->orWhere(fn (QueryBuilder $pickup) => $pickup
                    ->where(fn (QueryBuilder $p) => $this->wherePickupOnly($p))
                    ->whereExists($this->shopPlace()
                        ->whereColumn('shop_places.state', 'pincodes.state')
                        ->whereColumn('shop_places.city', 'pincodes.city'))));
    }

    /** The store's coverage row for the state, the city or the pincode of the outer `pincodes` row. */
    private function coverageRowOfPincodeRow(QueryBuilder $exists): void
    {
        $exists->from('seller_coverages')
            ->whereColumn('seller_coverages.seller_id', 'sellers.id')
            ->where(fn (QueryBuilder $m) => $m
                ->where(fn (QueryBuilder $r) => $r
                    ->where('seller_coverages.level', CoverageLevel::Pincode->value)
                    ->whereColumn('seller_coverages.pincode', 'pincodes.pincode'))
                ->orWhere(fn (QueryBuilder $r) => $r
                    ->where('seller_coverages.level', CoverageLevel::State->value)
                    ->whereColumn('seller_coverages.state', 'pincodes.state'))
                ->orWhere(fn (QueryBuilder $r) => $r
                    ->where('seller_coverages.level', CoverageLevel::City->value)
                    ->whereColumn('seller_coverages.state', 'pincodes.state')
                    ->whereColumn('seller_coverages.city', 'pincodes.city')));
    }

    /**
     * Seller::isPickupOnly() in SQL — change both together. A store without a
     * category or a business type takes orders, so only a category of a type
     * without orders rules it out.
     */
    private function wherePickupOnly(QueryBuilder $sellers): void
    {
        $sellers->where('sellers.delivery_type', DeliveryType::Pickup->value)
            ->whereNotExists(Category::query()
                ->whereColumn('categories.id', 'sellers.category_id')
                ->where(function (Builder $any): void {
                    foreach (BusinessType::cases() as $type) {
                        if (! $type->takesOrders()) {
                            $any->orWhere(fn (Builder $category) => $category->ofBusinessType($type));
                        }
                    }
                }));
    }

    /** The `pincodes` row of the shop's own pincode; none when the list does not hold it. */
    private function shopPlace(): QueryBuilder
    {
        return DB::table('pincodes as shop_places')->whereColumn('shop_places.pincode', 'sellers.pincode');
    }
}
