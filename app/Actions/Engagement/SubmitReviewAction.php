<?php

declare(strict_types=1);

namespace App\Actions\Engagement;

use App\Enums\OrderStatus;
use App\Enums\ReviewStatus;
use App\Exceptions\ReviewBlockedException;
use App\Models\Review;
use App\Models\User;
use App\Repositories\Contracts\OrderRepositoryContract;
use App\Repositories\Contracts\ReviewRepositoryContract;
use Illuminate\Database\UniqueConstraintViolationException;

/**
 * Files one review against one delivered order line.
 *
 * Every foreign key comes from trusted state, never from the form:
 *   - the customer is the signed-in account;
 *   - the order is loaded through OrderRepository::findForCustomer(), so a
 *     posted order id outside the account finds nothing;
 *   - the store is read off that order;
 *   - the item must be a line on that order.
 * Only the rating and the body are filled from input, which is all
 * Review::$fillable allows.
 */
final class SubmitReviewAction
{
    public function __construct(
        private readonly OrderRepositoryContract $orders,
        private readonly ReviewRepositoryContract $reviews,
    ) {}

    public function handle(User $customer, int $orderId, int $itemId, int $rating, string $body): Review
    {
        $customerId = (int) $customer->id;
        $order = $this->orders->findForCustomer($orderId, $customerId);

        if ($order === null
            || $order->status !== OrderStatus::Delivered
            || ! $order->lines->contains('item_id', $itemId)) {
            throw ReviewBlockedException::notReviewable();
        }

        if ($this->reviews->existsForOrderItem($customerId, $orderId, $itemId)) {
            throw ReviewBlockedException::alreadyReviewed();
        }

        $review = new Review(['rating' => $rating, 'body' => $body]);
        $review->customer_id = $customerId;
        $review->seller_id = (int) $order->seller_id;
        $review->order_id = (int) $order->id;
        $review->item_id = $itemId;
        // 4★ and up go live at once; 1–3★ wait for an admin (decided 09-12-2026).
        $review->status = ReviewStatus::forNewRating($rating);

        try {
            $review->save();
        } catch (UniqueConstraintViolationException) {
            // Two submits raced past the check above; the index held.
            throw ReviewBlockedException::alreadyReviewed();
        }

        return $review;
    }
}
