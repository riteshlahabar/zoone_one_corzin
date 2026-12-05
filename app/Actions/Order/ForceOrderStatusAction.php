<?php

declare(strict_types=1);

namespace App\Actions\Order;

use App\Actions\Order\Concerns\ChangesOrderStatus;
use App\Enums\OrderStatus;
use App\Enums\UserRole;
use App\Exceptions\OrderTransitionDeniedException;
use App\Models\Order;
use App\Models\User;

/**
 * The admin override: the one path that ignores TransitionTable.
 *
 * OrderStateMachine::force() only insists on a reason — it does not know who is
 * calling — so the admin check lives here, where every force-transition screen
 * must pass through it. The screen still needs its own middleware; this is the
 * floor, not the gate.
 */
final class ForceOrderStatusAction
{
    use ChangesOrderStatus;

    /** @throws OrderTransitionDeniedException */
    public function handle(
        Order $order,
        OrderStatus $target,
        User $by,
        string $reason,
    ): Order {
        if ($by->role !== UserRole::Admin) {
            throw new OrderTransitionDeniedException(
                'Only an administrator may force an order status.'
            );
        }

        return $this->forceStatus($order, $target, $by, $reason);
    }
}
