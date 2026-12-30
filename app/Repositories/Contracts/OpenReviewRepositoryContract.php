<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Models\Review;
use App\Support\Review\OpenReviewSubject;
use App\Support\SellerRating;
use Illuminate\Database\Eloquent\Builder;

/** Reviews any signed-in customer may give, of a store or of an admin's place. */
interface OpenReviewRepositoryContract
{
    /** A petrol pump or a market yard trader that customers can see now. */
    public function isOpenFor(OpenReviewSubject $subject): bool;

    /** The public rating: published reviews only. */
    public function rating(OpenReviewSubject $subject): SellerRating;

    /**
     * @param  list<int>  $placeIds
     * @return array<int, SellerRating> by place id; every id asked for is there
     */
    public function ratingsForPlaces(array $placeIds): array;

    /** The published words, newest first. Paginate the result. */
    public function comments(OpenReviewSubject $subject): Builder;

    /** This customer's own review of it, in any status. */
    public function givenBy(int $customerId, OpenReviewSubject $subject): ?Review;

    /** Whether anyone reviewed this place, in any status. */
    public function placeHasReviews(int $placeId): bool;
}
