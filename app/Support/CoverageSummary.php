<?php

declare(strict_types=1);

namespace App\Support;

use App\Enums\CoverageLevel;
use App\Models\Seller;
use App\Models\SellerCoverage;
use App\Repositories\Contracts\PincodeRepositoryContract;
use App\Repositories\Contracts\SellerCoverageRepositoryContract;

/**
 * One line saying where a store sells — "All India", "Maharashtra, Pune and
 * 2 more", "Pincode 411001"; its own city for a pickup-only store. For a
 * single-store screen: one query.
 */
final class CoverageSummary
{
    private const SHOWN = 2;

    public function __construct(
        private readonly SellerCoverageRepositoryContract $coverages,
        private readonly PincodeRepositoryContract $pincodes,
    ) {}

    public function for(Seller $seller): string
    {
        if ($seller->isPickupOnly()) {
            return $this->pincodes->centroid((string) $seller->pincode)?->city ?? 'Pincode '.$seller->pincode;
        }

        if ($seller->covers_all_india) {
            return 'All India';
        }

        $names = $this->coverages->forSeller((int) $seller->id)->toBase()
            ->sortBy(fn (SellerCoverage $row): int => match ($row->level) {
                CoverageLevel::State => 0,
                CoverageLevel::City => 1,
                CoverageLevel::Pincode => 2,
            })
            ->map(fn (SellerCoverage $row): string => match ($row->level) {
                CoverageLevel::State => (string) $row->state,
                CoverageLevel::City => (string) $row->city,
                CoverageLevel::Pincode => (string) $row->pincode,
            })
            ->prepend('Pincode '.$seller->pincode)
            ->unique()
            ->values();

        $shown = $names->take(self::SHOWN + 1)->implode(', ');
        $more = $names->count() - (self::SHOWN + 1);

        return $more > 0 ? "{$shown} and {$more} more" : $shown;
    }
}
