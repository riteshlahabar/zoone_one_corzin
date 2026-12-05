<?php

declare(strict_types=1);

namespace App\Actions\Order;

use App\Actions\Order\Concerns\ChangesOrderStatus;
use App\Enums\OrderActor;
use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\User;

/** Packed and waiting to leave the store, or to be collected. */
final class MarkOrderReadyAction
{
    use ChangesOrderStatus;

    public function handle(Order $order, User $by): Order
    {
        return $this->applyStatus(
            order: $order,
            target: OrderStatus::Ready,
            actor: OrderActor::Seller,
            by: $by,
        );
    }
}
