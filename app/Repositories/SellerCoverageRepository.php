<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Enums\CoverageLevel;
use App\Models\SellerCoverage;
use App\Repositories\Contracts\SellerCoverageRepositoryContract;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;

final class SellerCoverageRepository implements SellerCoverageRepositoryContract
{
    public function forSeller(int $sellerId): Collection
    {
        return SellerCoverage::query()
            ->where('seller_id', $sellerId)
            ->orderBy('state')
            ->orderBy('city')
            ->orderBy('pincode')
            ->get();
    }

    public function citiesWithoutPincodes(): array
    {
        return SellerCoverage::query()
            ->select(['city', 'state'])
            ->distinct()
            ->where('level', CoverageLevel::City->value)
            ->whereNotExists(fn (Builder $known) => $known
                ->from('pincodes')
                ->whereColumn('pincodes.state', 'seller_coverages.state')
                ->whereColumn('pincodes.city', 'seller_coverages.city'))
            ->orderBy('state')
            ->orderBy('city')
            ->get()
            ->map(fn (SellerCoverage $row): string => "{$row->city}, {$row->state}")
            ->all();
    }
}
