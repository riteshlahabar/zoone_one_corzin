<?php

declare(strict_types=1);

namespace Modules\Customer\Service\Support;

use App\Models\Seller;
use App\Repositories\Contracts\ReviewRepositoryContract;
use App\Repositories\Contracts\ServingStoreRepositoryContract;
use App\Serviceability\Haversine;
use App\Support\CustomerLocation;
use App\Support\SellerRating;
use Illuminate\Support\Collection;

/**
 * The per-provider labels a provider card shows — rating and distance — read
 * once for a whole page of providers rather than once per card.
 */
final class ProviderFacts
{
    public function __construct(
        private readonly ReviewRepositoryContract $reviews,
        private readonly ServingStoreRepositoryContract $servingStores,
        private readonly CustomerLocation $location,
    ) {}

    /** Store ids serving the header's pincode, or null when no location is set. */
    public function servingIds(): ?array
    {
        $pincode = $this->location->pincode();

        return $pincode === null ? null : $this->servingStores->idsServingPincode($pincode);
    }

    /**
     * @param  Collection<int, Seller>  $sellers
     * @return array{ratings: array<int, SellerRating>, distances: array<int, string>}
     */
    public function forSellers(Collection $sellers): array
    {
        $ids = $sellers->pluck('id')->map(fn ($id): int => (int) $id)->all();
        $centroid = $this->location->point();
        $distances = [];

        if ($centroid !== null) {
            foreach ($sellers as $seller) {
                if (! $seller->hasLocation()) {
                    continue;
                }

                $km = Haversine::kilometres((float) $seller->lat, (float) $seller->lng, $centroid->lat, $centroid->lng);
                $distances[(int) $seller->id] = $km < 1 ? 'Under 1 km away' : number_format($km, 1).' km away';
            }
        }

        return [
            'ratings' => $ids === [] ? [] : $this->reviews->ratingsForSellers($ids),
            'distances' => $distances,
        ];
    }

    public function locationLabel(): ?string
    {
        return $this->location->label();
    }
}
