<?php

declare(strict_types=1);

namespace App\Actions\Order;

use App\Actions\Order\Concerns\ChangesOrderStatus;
use App\Enums\OrderActor;
use App\Enums\OrderStatus;
use App\Models\Order;

/**
 * The money went back. Called by RefundPaymentAction once the gateway has
 * confirmed the refund, never by a screen — the table gives this move to
 * OrderActor::System alone, and only from Rejected or Cancelled.
 *
 * Refunded is terminal: this is the last thing that happens to a dead order.
 */
final class MarkOrderRefundedAction
{
    use ChangesOrderStatus;

    public function handle(Order $order): Order
    {
        return $this->applyStatus(
            order: $order,
            target: OrderStatus::Refunded,
            actor: OrderActor::System,
        );
    }
}
