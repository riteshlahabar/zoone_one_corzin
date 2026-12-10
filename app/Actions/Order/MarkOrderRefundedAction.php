<?php

declare(strict_types=1);

namespace App\Actions\Order;

use App\Actions\Order\Concerns\ChangesOrderStatus;
use App\Enums\OrderActor;
use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\User;

/**
 * The money went back. Called by RefundPaymentAction once the gateway has
 * confirmed the refund, or by RefundOrderAction when there was no online
 * payment to send back (offline / cash) and the refund is only recorded.
 *
 * Who may make the move, and from where, is TransitionTable's answer: System
 * or Admin from Rejected / Cancelled, System alone from Delivered.
 *
 * Refunded is terminal: this is the last thing that happens to an order.
 */
final class MarkOrderRefundedAction
{
    use ChangesOrderStatus;

    public function handle(
        Order $order,
        OrderActor $actor = OrderActor::System,
        ?User $by = null,
        ?string $reason = null,
    ): Order {
        return $this->applyStatus(
            order: $order,
            target: OrderStatus::Refunded,
            actor: $actor,
            by: $by,
            reason: $reason,
        );
    }
}
