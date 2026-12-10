<?php

declare(strict_types=1);

namespace App\Repositories\Concerns;

use App\Enums\CoverageLevel;
use App\Enums\SellerStatus;
use App\Models\SellerCoverage;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\DB;

/**
 * The one statement of "this store sells to that pincode":
 *
 *   all India  OR  its own shop pincode  OR  a coverage row for the
 *   pincode's state, its city (in that state), or the pincode itself.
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

        $sellers->where(fn (Builder $q) => $q
            ->where('sellers.covers_all_india', true)
            ->orWhere('sellers.pincode', $pincode)
            ->orWhereIn('sellers.id', $rows));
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
                ->where('sellers.covers_all_india', true)
                ->orWhereColumn('sellers.pincode', 'pincodes.pincode')
                ->orWhereExists(fn (QueryBuilder $e) => $e
                    ->from('seller_coverages')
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
                            ->whereColumn('seller_coverages.city', 'pincodes.city')))));
    }
}
