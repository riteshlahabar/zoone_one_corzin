<?php

declare(strict_types=1);

namespace App\Actions\Order;

use App\Actions\Order\Concerns\ChangesOrderStatus;
use App\Enums\OrderActor;
use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\User;

/**
 * The customer has the goods. Terminal, and the only status a payout run may
 * count — it stamps delivered_at, which is the settlement window's date.
 */
final class DeliverOrderAction
{
    use ChangesOrderStatus;

    public function handle(Order $order, User $by): Order
    {
        return $this->applyStatus(
            order: $order,
            target: OrderStatus::Delivered,
            actor: OrderActor::Seller,
            by: $by,
        );
    }
}
