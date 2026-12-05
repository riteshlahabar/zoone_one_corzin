<?php

declare(strict_types=1);

namespace App\Actions\Order;

use App\Actions\Order\Concerns\ChangesOrderStatus;
use App\Enums\OrderActor;
use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\User;

/** The seller commits to the order. Stock is no longer releasable after this. */
final class AcceptOrderAction
{
    use ChangesOrderStatus;

    public function handle(Order $order, User $by): Order
    {
        return $this->applyStatus(
            order: $order,
            target: OrderStatus::Accepted,
            actor: OrderActor::Seller,
            by: $by,
        );
    }
}
