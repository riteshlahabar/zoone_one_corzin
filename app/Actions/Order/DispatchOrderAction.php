<?php

declare(strict_types=1);

namespace App\Actions\Order;

use App\Actions\Order\Concerns\ChangesOrderStatus;
use App\Enums\OrderActor;
use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\User;

/**
 * Out for delivery — the seller delivers in v1, so there is no rider to assign.
 * The cancel window closes here: after this the goods have left the store.
 */
final class DispatchOrderAction
{
    use ChangesOrderStatus;

    public function handle(Order $order, User $by): Order
    {
        return $this->applyStatus(
            order: $order,
            target: OrderStatus::Dispatched,
            actor: OrderActor::Seller,
            by: $by,
        );
    }
}
