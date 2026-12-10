<?php

declare(strict_types=1);

namespace App\Actions\Order;

use App\Actions\Order\Concerns\ChangesOrderStatus;
use App\Enums\OrderActor;
use App\Enums\OrderStatus;
use App\Exceptions\OrderTransitionDeniedException;
use App\Models\Order;
use App\Models\User;

/**
 * An admin pushing an order one step along the store's own path — accepted,
 * preparing, ready, dispatched, delivered — when the store cannot, with a
 * reason on record.
 *
 * Not a bypass: the state machine still decides, as OrderActor::Admin, so a
 * skipped step or a move out of a finished order is refused. Cancelled and
 * Refunded are refused here too, because each has its own action with its
 * own side effect (stock restore, payment refund).
 */
final class ForceOrderStatusAction
{
    use ChangesOrderStatus;

    /** @throws OrderTransitionDeniedException */
    public function handle(Order $order, OrderStatus $target, User $by, string $reason): Order
    {
        if (in_array($target, [OrderStatus::Cancelled, OrderStatus::Refunded], true)) {
            throw new OrderTransitionDeniedException("Use the {$target->label()} action for that move.");
        }

        $reason = $this->requireReason($reason, 'A status change by an admin needs a reason.');

        return $this->applyStatus(
            order: $order,
            target: $target,
            actor: OrderActor::Admin,
            by: $by,
            reason: $reason,
        );
    }
}
