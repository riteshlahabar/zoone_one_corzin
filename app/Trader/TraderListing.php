<?php

declare(strict_types=1);

namespace App\Trader;

use App\Enums\TraderSort;
use App\Places\NearbyPage;
use App\Repositories\Contracts\OpenReviewRepositoryContract;
use App\Repositories\Contracts\PincodeRepositoryContract;
use App\Repositories\Contracts\ReviewRepositoryContract;
use App\Repositories\Contracts\TraderListRepositoryContract;
use App\Serviceability\AroundPincode;
use App\Support\MapPoint;
use App\Support\Pincode;
use App\Support\SellerRating;
use Illuminate\Database\Query\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/**
 * The traders list, one page at a time: those near a customer who chose a
 * location, else all. As on Nearby Places, nothing further away than `KM` is
 * listed and a store shows whether or not it delivers to the pincode.
 *
 * Near a location at most NearbyPage::CAP are loaded, few enough to order in
 * PHP; without one the database orders and pages.
 */
final class TraderListing
{
    /** The longest distance Nearby Places offers: a wholesale buyer travels further than a shopper. */
    public const KM = 25;

    private const PRODUCTS_ON_CARD = 4;

    public function __construct(
        private readonly TraderListRepositoryContract $traders,
        private readonly PincodeRepositoryContract $pincodes,
        private readonly ReviewRepositoryContract $storeReviews,
        private readonly OpenReviewRepositoryContract $placeReviews,
    ) {}

    /** Null when the customer chose no location: then everything is listed. */
    public function around(?string $pincode, ?MapPoint $gps): ?AroundPincode
    {
        return Pincode::isValid((string) $pincode)
            ? new AroundPincode((string) $pincode, $gps ?? $this->pincodes->located((string) $pincode), (float) self::KM)
            : null;
    }

    /** @return LengthAwarePaginator<int, TraderCard> */
    public function page(TraderFilters $filters, ?AroundPincode $around, int $perPage, int $page): LengthAwarePaginator
    {
        $near = $around === null ? null : $this->ordered($this->traders->around($around, $filters), $filters->sort);
        $total = $near === null ? $this->traders->rows($filters)->getCountForPagination() : $near->count();
        $page = NearbyPage::clamp($page, $total, $perPage);

        $rows = $near?->forPage($page, $perPage)->values() ?? $this->orderedRows($filters)->forPage($page, $perPage)->get();

        return new LengthAwarePaginator($this->cards($this->traders->profiles($rows)), $total, $perPage, $page);
    }

    /** @return list<string> the markets to choose from: those of the traders this customer can see */
    public function markets(?AroundPincode $around): array
    {
        return $this->traders->markets($around === null ? null : $this->traders->around($around, new TraderFilters));
    }

    private function orderedRows(TraderFilters $filters): Builder
    {
        $rows = $this->traders->rows($filters);

        if ($filters->sort === TraderSort::Rating) {
            $rows->orderByDesc('rating')->orderByDesc('reviews');
        }

        return $rows->orderBy('name')->orderBy('is_store')->orderBy('id');
    }

    /**
     * @param  Collection<int, object>  $rows
     * @return Collection<int, object> the nearest NearbyPage::CAP, in the chosen order
     */
    private function ordered(Collection $rows, TraderSort $sort): Collection
    {
        $nearest = $rows->sort(fn (object $a, object $b): int => AroundPincode::rank($a->distance_km, $a->name) <=> AroundPincode::rank($b->distance_km, $b->name))
            ->take(NearbyPage::CAP);

        return match ($sort) {
            TraderSort::Recommended => $nearest->values(),
            TraderSort::Rating => $nearest->sort(fn (object $a, object $b): int => [(float) $b->rating, (int) $b->reviews] <=> [(float) $a->rating, (int) $a->reviews])->values(),
            TraderSort::Name => $nearest->sortBy(fn (object $row): string => mb_strtolower($row->name))->values(),
        };
    }

    /**
     * @param  Collection<int, TraderProfile>  $traders
     * @return Collection<int, TraderCard>
     */
    private function cards(Collection $traders): Collection
    {
        [$stores, $places] = $traders->partition(fn (TraderProfile $trader): bool => $trader->isStore());
        $storeRatings = $this->storeReviews->ratingsForSellers($stores->map->id()->all());
        $placeRatings = $this->placeReviews->ratingsForPlaces($places->map->id()->all());
        $products = $this->traders->productNames($traders);

        return $traders->map(fn (TraderProfile $trader): TraderCard => new TraderCard(
            $trader,
            ($trader->isStore() ? $storeRatings : $placeRatings)[$trader->id()] ?? SellerRating::none(),
            array_slice($products[$trader->key()] ?? [], 0, self::PRODUCTS_ON_CARD),
        ));
    }
}
