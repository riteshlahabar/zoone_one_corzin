<?php

declare(strict_types=1);

namespace Modules\Customer\Order\Livewire\Concerns;

use App\Enums\DeliveryType;
use App\Enums\OrderStatus;
use App\Models\Order;

/**
 * The status chip and headline the confirmation, detail and tracking designs
 * all draw, derived from the order's own status. The step-by-step strip with
 * a time on every step is DerivesStatusTrail.
 *
 * It reads OrderStatus and nothing else: no screen decides where an order has
 * got to, and no screen writes a status.
 */
trait DerivesOrderProgress
{
    /** Finished the wrong way: there is no progress left to draw. */
    protected function isStopped(OrderStatus $status): bool
    {
        return in_array($status, [
            OrderStatus::Rejected,
            OrderStatus::Cancelled,
            OrderStatus::Refunded,
        ], true);
    }

    /** The chip class the design uses for a status: ok, transit or cancelled. */
    protected function statusTone(OrderStatus $status): string
    {
        return match (true) {
            $status === OrderStatus::Delivered => '',
            $this->isStopped($status) => 'cancelled',
            default => 'transit',
        };
    }

    /**
     * A one-line answer to "where is my order?" for the status strip header.
     */
    protected function progressHeadline(Order $order): string
    {
        $pickup = $order->delivery_type === DeliveryType::Pickup;

        return match ($order->status) {
            OrderStatus::PendingPayment => 'Waiting for payment',
            OrderStatus::Placed => 'Sent to the store',
            OrderStatus::Accepted => 'The store has accepted your order',
            OrderStatus::Preparing => 'Your order is being prepared',
            OrderStatus::Ready => $pickup ? 'Packed and ready for you to collect' : 'Packed and ready to leave the store',
            OrderStatus::Dispatched => $pickup ? 'Handed over at the store' : 'On the way to you',
            OrderStatus::Delivered => 'Delivered successfully',
            OrderStatus::Rejected => 'The store could not take this order',
            OrderStatus::Cancelled => 'Cancelled',
            OrderStatus::Refunded => 'Refunded',
        };
    }
}
