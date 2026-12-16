<?php

declare(strict_types=1);

namespace App\Actions\Engagement;

use App\Enums\OrderStatus;
use App\Exceptions\ReviewBlockedException;
use App\Models\Review;
use App\Models\User;
use App\Repositories\Contracts\OrderRepositoryContract;
use App\Repositories\Contracts\ReviewRepositoryContract;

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
        private readonly ReviewWriter $writer,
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

        return $this->writer->write($customer, [
            'seller_id' => (int) $order->seller_id,
            'item_id' => $itemId,
            'order_id' => (int) $order->id,
        ], $rating, $body, ReviewBlockedException::alreadyReviewed());
    }
}
