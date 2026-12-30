<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Enums\BookingStatus;
use App\Enums\OrderStatus;
use App\Enums\ReviewStatus;
use App\Enums\TableBookingStatus;
use App\Models\Booking;
use App\Models\OrderLine;
use App\Models\Review;
use App\Models\TableBooking;
use App\Repositories\Contracts\ReviewRepositoryContract;
use App\Support\SellerRating;
use Illuminate\Contracts\Database\Query\Builder as QueryBuilder;
use Illuminate\Database\Eloquent\Builder;

/**
 * Every aggregate here is computed live over the (seller_id, rating) index.
 * Nothing is denormalised onto sellers: a cached average is a number that can
 * be wrong, and keeping it right would mean this lane writing to a table two
 * other lanes already own.
 *
 * The selectRaw strings are constant literals with no interpolation and no
 * binding — the same shape ReportRepository uses. No value from a request
 * reaches SQL as text anywhere in this file.
 */
final class ReviewRepository implements ReviewRepositoryContract
{
    /** count + average, named for SellerRating::fromAggregate(). */
    private const AGGREGATE = 'count(*) as reviews_count, '
        .'coalesce(avg(rating), 0) as reviews_average';

    public function ratingForSeller(int $sellerId): SellerRating
    {
        return SellerRating::fromAggregate(
            Review::query()
                ->forSeller($sellerId)
                ->published()
                ->selectRaw(self::AGGREGATE)
                ->first()
        );
    }

    /**
     * One grouped query for the whole page of cards. The ids are cast to int
     * before they reach whereIn, so a list arriving from a screen cannot carry
     * anything but integers.
     *
     * @param  list<int>  $sellerIds
     * @return array<int, SellerRating>
     */
    public function ratingsForSellers(array $sellerIds): array
    {
        $ids = array_values(array_unique(array_map('intval', $sellerIds)));

        if ($ids === []) {
            return [];
        }

        $rows = Review::query()
            ->whereIn('seller_id', $ids)
            ->published()
            ->groupBy('seller_id')
            ->selectRaw('seller_id, '.self::AGGREGATE)
            ->get()
            ->keyBy('seller_id');

        $ratings = [];

        foreach ($ids as $id) {
            $ratings[$id] = SellerRating::fromAggregate($rows->get($id));
        }

        return $ratings;
    }

    public function shopRatingForSeller(int $sellerId): SellerRating
    {
        return SellerRating::fromAggregate(
            Review::query()
                ->forSeller($sellerId)
                ->about('store')
                ->published()
                ->selectRaw(self::AGGREGATE)
                ->first()
        );
    }

    public function shopCommentsForSeller(int $sellerId): Builder
    {
        return Review::query()
            ->forSeller($sellerId)
            ->about('store')
            ->published()
            ->where('body', '!=', '')
            ->with('customer:id,name')
            ->ordered();
    }

    public function ratingForItem(int $itemId): SellerRating
    {
        return SellerRating::fromAggregate(
            Review::query()
                ->forProduct($itemId)
                ->published()
                ->selectRaw(self::AGGREGATE)
                ->first()
        );
    }

    public function historyQuery(int $customerId): Builder
    {
        return Review::query()
            ->with([
                'seller:id,seller_account_id,is_published,store_name,slug',
                'place:id,name',
                'item:id,name',
                'order:id,order_number',
                'booking:id,reference',
                'tableBooking:id,reference',
            ])
            ->forCustomer($customerId)
            ->ordered();
    }

    /**
     * Delivered lines with no review row against the same (order, item) pair.
     *
     * whereNotExists over order_lines rather than whereDoesntHave, because
     * OrderLine has no reviews relation and adding one would put a review
     * concern on another lane's model.
     */
    public function pendingQuery(int $customerId): Builder
    {
        return OrderLine::query()
            ->with(['order:id,order_number,seller_id,delivered_at', 'order.seller:id,seller_account_id,is_published,store_name'])
            ->whereHas(
                'order',
                fn (Builder $query) => $query
                    ->forCustomer($customerId)
                    ->where('status', OrderStatus::Delivered->value)
            )
            ->whereNotExists(
                fn (QueryBuilder $query) => $query
                    ->from('reviews')
                    ->where('reviews.customer_id', $customerId)
                    ->whereColumn('reviews.order_id', 'order_lines.order_id')
                    ->whereColumn('reviews.item_id', 'order_lines.item_id')
            )
            ->orderByDesc('order_id')
            ->orderByDesc('id');
    }

    public function pendingBookingsQuery(int $customerId): Builder
    {
        return Booking::query()
            ->with('seller:id,seller_account_id,is_published,store_name')
            ->forCustomer($customerId)
            ->inStatuses([BookingStatus::Completed])
            ->whereDoesntHave('review')
            ->orderByDesc('completed_at')
            ->orderByDesc('id');
    }

    public function pendingTableBookingsQuery(int $customerId): Builder
    {
        return TableBooking::query()
            ->with('seller:id,seller_account_id,is_published,store_name')
            ->where('customer_id', $customerId)
            ->where('status', TableBookingStatus::Completed->value)
            ->whereDoesntHave('reviews')
            ->orderByDesc('starts_at')
            ->orderByDesc('id');
    }

    public function findForCustomer(int $reviewId, int $customerId): ?Review
    {
        return Review::query()
            ->with(['seller:id,seller_account_id,is_published,store_name', 'place:id,name', 'item:id,name', 'order:id,order_number'])
            ->forCustomer($customerId)
            ->whereKey($reviewId)
            ->first();
    }

    public function countForCustomer(int $customerId): int
    {
        return Review::query()->forCustomer($customerId)->count();
    }

    public function ratingGivenByCustomer(int $customerId): SellerRating
    {
        return SellerRating::fromAggregate(
            Review::query()
                ->forCustomer($customerId)
                ->selectRaw(self::AGGREGATE)
                ->first()
        );
    }

    public function existsForOrderItem(int $customerId, int $orderId, int $itemId): bool
    {
        return Review::query()
            ->forCustomer($customerId)
            ->where('order_id', $orderId)
            ->where('item_id', $itemId)
            ->exists();
    }

    public function existsForBooking(int $bookingId): bool
    {
        return Review::query()->where('booking_id', $bookingId)->whereNotNull('item_id')->exists();
    }

    public function publishedForItem(int $itemId): Builder
    {
        return Review::query()
            ->published()
            ->with('customer:id,name')
            ->forProduct($itemId)
            ->ordered();
    }

    public function moderationQuery(): Builder
    {
        return Review::query()->with([
            'customer:id,name,email',
            'seller:id,seller_account_id,is_published,store_name',
            'place:id,name',
            'item:id,name',
            'order:id,order_number',
            'booking:id,reference',
            'moderatedBy:id,name',
        ]);
    }

    public function publishedForSeller(int $sellerId): Builder
    {
        return Review::query()
            ->forSeller($sellerId)
            ->published()
            ->with(['customer:id,name', 'item:id,name', 'order:id,order_number', 'booking:id,reference']);
    }

    public function findForModeration(int $reviewId): ?Review
    {
        return $this->moderationQuery()->find($reviewId);
    }

    public function pendingCount(): int
    {
        return Review::query()->where('status', ReviewStatus::Pending->value)->count();
    }
}
