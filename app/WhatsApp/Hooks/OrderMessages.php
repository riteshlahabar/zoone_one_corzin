<?php

declare(strict_types=1);

namespace App\WhatsApp\Hooks;

use App\Actions\WhatsApp\QueueWhatsAppMessageAction;
use App\Enums\DeliveryType;
use App\Enums\OrderActor;
use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\OrderStatusEvent;
use App\WhatsApp\Messages\MessageType;

/**
 * Which WhatsApp messages one order status change sends, and to whom.
 *
 * Runs on the OrderStatusEvent row that ChangesOrderStatus writes inside the
 * status transaction — the one place every order move passes — so each move
 * queues its messages once, and a rolled-back move queues none.
 *
 * An order still awaiting online payment was never announced, so nothing is
 * sent when it is cancelled unpaid. Nobody is told about their own action,
 * except the customer's confirmation that the order is placed.
 */
final class OrderMessages
{
    public function __construct(private readonly QueueWhatsAppMessageAction $queue) {}

    public function forEvent(OrderStatusEvent $event): void
    {
        if ($event->from_status === OrderStatus::PendingPayment && $event->to_status === OrderStatus::Cancelled) {
            return;
        }

        $order = Order::query()->with(['customer', 'seller.owner', 'lines', 'payments'])->find($event->order_id);

        if ($order === null) {
            return;
        }

        if ($type = $this->customerMessage($event, $order)) {
            $this->queue->handle(
                $type,
                $order->delivery_phone ?: $order->customer?->phone,
                OrderValues::of($order, $event, $this->customerLink($type, $order)),
                "order-event:{$event->id}:customer",
                (string) $order->order_number,
            );
        }

        if ($type = $this->sellerMessage($event)) {
            $this->queue->handle(
                $type,
                $order->seller?->phone ?: $order->seller?->owner?->phone,
                OrderValues::of($order, $event, MessageLinks::to('seller.order.show', ['id' => $order->id])),
                "order-event:{$event->id}:seller",
                (string) $order->order_number,
            );
        }
    }

    private function customerMessage(OrderStatusEvent $event, Order $order): ?MessageType
    {
        return match ($event->to_status) {
            OrderStatus::Placed => MessageType::OrderPlaced,
            OrderStatus::Accepted => MessageType::OrderAccepted,
            OrderStatus::Rejected => MessageType::OrderRejected,
            OrderStatus::Ready => $order->delivery_type === DeliveryType::Pickup ? MessageType::OrderReadyForPickup : null,
            OrderStatus::Dispatched => MessageType::OrderOutForDelivery,
            OrderStatus::Delivered => MessageType::OrderDelivered,
            OrderStatus::Cancelled => $event->actor === OrderActor::Customer ? null : MessageType::OrderCancelled,
            OrderStatus::Refunded => MessageType::OrderRefunded,
            default => null,
        };
    }

    private function sellerMessage(OrderStatusEvent $event): ?MessageType
    {
        return match (true) {
            $event->to_status === OrderStatus::Placed => MessageType::SellerNewOrder,
            $event->to_status === OrderStatus::Cancelled && $event->actor !== OrderActor::Seller => MessageType::SellerOrderCancelled,
            default => null,
        };
    }

    private function customerLink(MessageType $type, Order $order): string
    {
        return $type === MessageType::OrderDelivered
            ? MessageLinks::to('customer.account.reviews')
            : MessageLinks::to('customer.order', ['id' => $order->id]);
    }
}
