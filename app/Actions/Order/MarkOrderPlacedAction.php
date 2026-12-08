<?php

declare(strict_types=1);

namespace App\Actions\Order;

use App\Actions\Order\Concerns\ChangesOrderStatus;
use App\Enums\OrderActor;
use App\Enums\OrderStatus;
use App\Models\Order;

/**
 * The order enters the seller's queue. Called by PlaceOrderAction while
 * payment is offline (decision 05-12); VerifyPaymentAction calls it once
 * Razorpay is wired. Never by a screen — the table gives this move to
 * OrderActor::System alone.
 *
 * This is the point the commission snapshot on the lines becomes final and the
 * order enters the seller's queue. It stamps placed_at.
 */
final class MarkOrderPlacedAction
{
    use ChangesOrderStatus;

    public function handle(Order $order): Order
    {
        return $this->applyStatus(
            order: $order,
            target: OrderStatus::Placed,
            actor: OrderActor::System,
        );
    }
}
