<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Models\Review;
use App\Support\SellerRating;
use Illuminate\Database\Eloquent\Builder;

/**
 * Review reads. Two audiences, and the difference matters.
 *
 * The customer-facing methods all take a customer id and scope to it, so a
 * review id arriving from a form can only ever resolve inside that account.
 *
 * The rating methods are deliberately unscoped: a store average is public, and
 * the provider cards that read it belong to a visitor who may not be signed in
 * at all. They expose no review text and no reviewer — only the aggregate.
 */
interface ReviewRepositoryContract
{
    /**
     * One store's public rating: the average of every published review it has,
     * of the shop itself and of what it sold, and the count behind it. An unrated store
     * comes back as SellerRating::none(), never null, so a card never has to
     * null-check before formatting.
     */
    public function ratingForSeller(int $sellerId): SellerRating;

    /**
     * The same read for a page of stores, in one query.
     *
     * @param  list<int>  $sellerIds
     * @return array<int, SellerRating> keyed by seller id; every id asked for
     *                                  is present, unrated ones as none()
     */
    public function ratingsForSellers(array $sellerIds): array;

    /** The reviews of the shop itself only, for its own page beside the public rating. */
    public function shopRatingForSeller(int $sellerId): SellerRating;

    /** The published words about the shop itself, newest first. Paginate the result. */
    public function shopCommentsForSeller(int $sellerId): Builder;

    /** One item's average, for a product or service detail page. */
    public function ratingForItem(int $itemId): SellerRating;

    /**
     * The customer's own reviews, newest first, as a query so the screen
     * paginates server-side rather than loading the lot.
     */
    public function historyQuery(int $customerId): Builder;

    /**
     * Delivered order lines this customer has not reviewed yet — the "pending
     * reviews" list. A query, for the same pagination reason.
     *
     * It reads order_lines rather than reviews because the question is about
     * absence, and absence has no row to select.
     */
    public function pendingQuery(int $customerId): Builder;

    /** Completed bookings this customer has not reviewed yet, newest first. */
    public function pendingBookingsQuery(int $customerId): Builder;

    /** Completed table bookings this customer has not rated yet, newest first. */
    public function pendingTableBookingsQuery(int $customerId): Builder;

    /** IDOR-safe load for the edit modal. */
    public function findForCustomer(int $reviewId, int $customerId): ?Review;

    public function countForCustomer(int $customerId): int;

    /** The "average rating given" tile. none() until the first review. */
    public function ratingGivenByCustomer(int $customerId): SellerRating;

    /** Whether this line already has a review, so submit cannot double up. */
    public function existsForOrderItem(int $customerId, int $orderId, int $itemId): bool;

    /** Whether this booking's service already has its one review. */
    public function existsForBooking(int $bookingId): bool;

    /** One product's or service's public reviews, newest first. Paginate the result. */
    public function publishedForItem(int $itemId): Builder;

    /** Every review, any status, for the admin queue. */
    public function moderationQuery(): Builder;

    /** One store's public reviews, for its own panel. */
    public function publishedForSeller(int $sellerId): Builder;

    public function findForModeration(int $reviewId): ?Review;

    /** 1–3★ reviews waiting for an admin. */
    public function pendingCount(): int;
}
