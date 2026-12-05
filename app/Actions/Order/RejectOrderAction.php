<?php

declare(strict_types=1);

namespace App\Actions\Order;

use App\Actions\Order\Concerns\ChangesOrderStatus;
use App\Enums\OrderActor;
use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\User;

/**
 * The seller refuses the order. Terminal except for the refund, which the
 * payment side moves on from here — see OrderStateMachine::owesRefund().
 */
final class RejectOrderAction
{
    use ChangesOrderStatus;

    public function handle(Order $order, User $by, string $reason): Order
    {
        return $this->applyStatus(
            order: $order,
            target: OrderStatus::Rejected,
            actor: OrderActor::Seller,
            by: $by,
            reason: $this->requireReason(
                $reason,
                'Tell the customer why the order was rejected.',
            ),
        );
    }
}
