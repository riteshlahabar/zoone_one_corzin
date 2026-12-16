<?php

declare(strict_types=1);

namespace Modules\Seller\Order\Livewire\Concerns;

use App\Actions\Order\AcceptOrderAction;
use App\Actions\Order\DeliverOrderAction;
use App\Actions\Order\DispatchOrderAction;
use App\Actions\Order\MarkOrderReadyAction;
use App\Actions\Order\RejectOrderAction;
use App\Actions\Order\StartPreparingOrderAction;
use App\Enums\DeliveryType;
use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\User;

/**
 * The six moves a seller may make, as one map from target status to Action.
 *
 * Why a map rather than six buttons with six methods: the panel offers only
 * what OrderStateMachine::next() reports, so the buttons are generated from
 * the table. A hardcoded button per transition would be a second copy of the
 * state machine, free to drift from it — which docs/map/seller.md forbids.
 *
 * Nothing here decides whether a move is legal. Each Action asks the machine,
 * as OrderActor::Seller, so a stale screen cannot post a move it may not make.
 */
trait MovesOrderStatus
{
    /**
     * Target status => the Action that performs it.
     *
     * Cancelled is absent on purpose: the table gives it to the customer and
     * admin only, so a seller refuses an order by rejecting it, with a reason.
     *
     * @return array<string, class-string>
     */
    private function actionMap(): array
    {
        return [
            OrderStatus::Accepted->value => AcceptOrderAction::class,
            OrderStatus::Rejected->value => RejectOrderAction::class,
            OrderStatus::Preparing->value => StartPreparingOrderAction::class,
            OrderStatus::Ready->value => MarkOrderReadyAction::class,
            OrderStatus::Dispatched->value => DispatchOrderAction::class,
            OrderStatus::Delivered->value => DeliverOrderAction::class,
        ];
    }

    /** Only Rejected needs the customer told why, so only it asks for a reason. */
    private function needsReason(OrderStatus $target): bool
    {
        return $target === OrderStatus::Rejected;
    }

    /**
     * Runs the move. The reason is passed only to the Action that takes one,
     * so no Action grows an argument it does not use.
     */
    private function runMove(Order $order, OrderStatus $target, User $by, string $reason): Order
    {
        $action = app($this->actionMap()[$target->value]);

        return $this->needsReason($target)
            ? $action->handle($order, $by, $reason)
            : $action->handle($order, $by);
    }

    /** What a move is called on a button, in the seller's own terms. */
    private function moveLabel(OrderStatus $target, Order $order): string
    {
        return match ($target) {
            OrderStatus::Accepted => 'Accept order',
            OrderStatus::Rejected => 'Reject with a reason',
            OrderStatus::Preparing => 'Start preparing',
            OrderStatus::Ready => 'Mark ready',
            OrderStatus::Dispatched => $order->delivery_type === DeliveryType::Pickup ? 'Hand over to customer' : 'Out for delivery',
            OrderStatus::Delivered => 'Mark delivered',
            default => $target->label(),
        };
    }

    /** What the seller is told once the move went through. */
    private function moveMessage(OrderStatus $target, Order $order): string
    {
        return match ($target) {
            OrderStatus::Accepted => "Order {$order->order_number} accepted.",
            OrderStatus::Rejected => "Order {$order->order_number} was rejected and the customer told why.",
            OrderStatus::Preparing => "Order {$order->order_number} is being prepared.",
            OrderStatus::Ready => "Order {$order->order_number} is packed and ready.",
            OrderStatus::Dispatched => $order->delivery_type === DeliveryType::Pickup
                ? "Order {$order->order_number} was handed over to the customer."
                : "Order {$order->order_number} is out for delivery.",
            OrderStatus::Delivered => "Order {$order->order_number} is delivered. It now counts towards your payout.",
            default => "Order {$order->order_number} updated.",
        };
    }
}
