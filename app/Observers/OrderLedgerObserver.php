<?php

declare(strict_types=1);

namespace App\Observers;

use App\Actions\Wallet\RecordOrderRefundAction;
use App\Enums\OrderStatus;
use App\Models\Order;

/**
 * Posts the wallet refund entry when an order's status becomes Refunded.
 *
 * An observer rather than a call inside MarkOrderRefundedAction so that
 * action's signature and body stay untouched. It fires on the same save that
 * ChangesOrderStatus (the only writer of orders.status) performs, so it runs
 * inside whatever transaction the refund flow opened.
 */
final class OrderLedgerObserver
{
    public function __construct(private readonly RecordOrderRefundAction $refund) {}

    public function updated(Order $order): void
    {
        if ($order->wasChanged('status') && $order->status === OrderStatus::Refunded) {
            $this->refund->handle($order);
        }
    }
}
