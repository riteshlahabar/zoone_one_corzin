<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\Review;
use App\Repositories\Contracts\OpenReviewRepositoryContract;
use App\Repositories\Contracts\PlaceRepositoryContract;
use App\Repositories\Contracts\ReviewRepositoryContract;
use App\Repositories\Contracts\SellerRepositoryContract;
use App\Support\Review\OpenReviewSubject;
use App\Support\SellerRating;
use Illuminate\Database\Eloquent\Builder;

/** A store's rating and words are ReviewRepository's own; a place's are read here the same way. */
final class OpenReviewRepository implements OpenReviewRepositoryContract
{
    private const AGGREGATE = 'count(*) as reviews_count, coalesce(avg(rating), 0) as reviews_average';

    public function __construct(
        private readonly ReviewRepositoryContract $reviews,
        private readonly SellerRepositoryContract $sellers,
        private readonly PlaceRepositoryContract $places,
    ) {}

    public function isOpenFor(OpenReviewSubject $subject): bool
    {
        $type = $subject->placeId === null
            ? $this->sellers->findPubliclyListed((int) $subject->sellerId)?->businessType()
            : $this->places->findListed($subject->placeId)?->category->business_type;

        return $type?->enquiryOnly() === true;
    }

    public function rating(OpenReviewSubject $subject): SellerRating
    {
        return $subject->placeId === null
            ? $this->reviews->ratingForSeller((int) $subject->sellerId)
            : $this->ratingsForPlaces([$subject->placeId])[$subject->placeId];
    }

    public function ratingsForPlaces(array $placeIds): array
    {
        $ids = array_values(array_unique(array_map('intval', $placeIds)));

        if ($ids === []) {
            return [];
        }

        $rows = Review::query()
            ->whereIn('place_id', $ids)
            ->published()
            ->groupBy('place_id')
            ->selectRaw('place_id, '.self::AGGREGATE)
            ->get()
            ->keyBy('place_id');

        $ratings = [];

        foreach ($ids as $id) {
            $ratings[$id] = SellerRating::fromAggregate($rows->get($id));
        }

        return $ratings;
    }

    public function comments(OpenReviewSubject $subject): Builder
    {
        return $subject->placeId === null
            ? $this->reviews->shopCommentsForSeller((int) $subject->sellerId)
            : Review::query()
                ->where('place_id', $subject->placeId)
                ->published()
                ->where('body', '!=', '')
                ->with('customer:id,name')
                ->ordered();
    }

    public function givenBy(int $customerId, OpenReviewSubject $subject): ?Review
    {
        return Review::query()
            ->forCustomer($customerId)
            ->where('store_review_key', $subject->key($customerId))
            ->first();
    }

    public function placeHasReviews(int $placeId): bool
    {
        return Review::query()->where('place_id', $placeId)->exists();
    }
}
