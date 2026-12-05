<?php

declare(strict_types=1);

namespace App\Actions\Order;

use App\Actions\Order\Concerns\ChangesOrderStatus;
use App\Enums\OrderActor;
use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\User;

/**
 * Cancellation by the customer, by an admin, or by the payment expiry job.
 *
 * Which of those three may cancel from which status is TransitionTable's
 * decision, not this action's — a seller cancelling is refused there, and an
 * order already dispatched is refused for everyone.
 */
final class CancelOrderAction
{
    use ChangesOrderStatus;

    public function handle(
        Order $order,
        OrderActor $actor,
        string $reason,
        ?User $by = null,
    ): Order {
        return $this->applyStatus(
            order: $order,
            target: OrderStatus::Cancelled,
            actor: $actor,
            by: $by,
            reason: $this->requireReason(
                $reason,
                'A cancellation needs a reason.',
            ),
        );
    }
}
