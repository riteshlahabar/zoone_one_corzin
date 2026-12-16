<?php

declare(strict_types=1);

namespace Tests\Smoke\Concerns;

use App\Enums\DeliveryType;
use App\Enums\OrderActor;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\RefundReason;
use App\Enums\RefundRequestStatus;
use App\Enums\RefundRequestType;
use App\Enums\ReviewHideReason;
use App\Enums\ReviewStatus;
use App\Models\Order;
use App\Models\Payment;

/** Orders, payments, refund requests and reviews in every state. Part of BuildsEveryStatus. */
trait FillsOrderRows
{
    private function fillOrderRows(): void
    {
        $payments = PaymentStatus::cases();
        $gateways = [Payment::COD, 'razorpay', 'offline'];

        foreach (OrderStatus::cases() as $index => $status) {
            $order = $this->orderIn($status, $this->pick([DeliveryType::Seller, DeliveryType::Pickup], $index));
            $this->row('payments', [
                'order_id' => $order->id, 'gateway' => $this->pick($gateways, $index), 'status' => $this->pick($payments, $index)->value,
                'gateway_order_id' => 'order-'.$index, 'amount' => 379, 'paid_at' => now(), 'failure_reason' => 'Card declined',
            ]);
        }

        $this->fillRefundRows();
        $this->fillReviewRows();
    }

    private function orderIn(OrderStatus $status, DeliveryType $delivery = DeliveryType::Seller): Order
    {
        $order = $this->makeOrder([[$this->item, 1]]);
        $order->forceFill([
            'status' => $status->value, 'delivery_type' => $delivery->value, 'placed_at' => now(), 'status_changed_at' => now(),
            'delivered_at' => in_array($status, [OrderStatus::Delivered, OrderStatus::Refunded], true) ? now() : null,
            'status_reason' => 'Asked by the customer',
        ])->save();

        foreach (OrderActor::cases() as $actor) {
            $this->row('order_status_events', [
                'order_id' => $order->id, 'from_status' => OrderStatus::PendingPayment->value, 'to_status' => $status->value,
                'actor' => $actor->value, 'reason' => 'Asked by the customer', 'created_at' => now(),
            ], false);
        }

        return $order->refresh();
    }

    private function fillRefundRows(): void
    {
        foreach (RefundReason::cases() as $index => $reason) {
            $order = $this->orderIn(OrderStatus::Delivered);
            $request = $this->row('refund_requests', [
                'order_id' => $order->id, 'customer_id' => $this->customer->id, 'seller_id' => $this->store->id,
                'status' => $this->pick(RefundRequestStatus::cases(), $index)->value, 'reason' => $reason->value,
                'request_type' => $this->pick(RefundRequestType::cases(), $index)->value, 'note' => 'The box was open',
                'decision_note' => 'Agreed with the store', 'approved_amount' => 100,
            ]);
            $this->row('refund_request_lines', ['refund_request_id' => $request, 'order_line_id' => $order->lines()->value('id'), 'qty' => 1, 'amount' => 100]);
        }
    }

    private function fillReviewRows(): void
    {
        foreach (ReviewHideReason::cases() as $index => $reason) {
            $status = $this->pick(ReviewStatus::cases(), $index);
            $this->row('reviews', [
                'customer_id' => $this->customer->id, 'seller_id' => $this->store->id, 'item_id' => $this->item->id,
                'order_id' => $this->orderIn(OrderStatus::Delivered)->id, 'rating' => $index + 1, 'body' => 'Good rice, quick delivery.',
                'status' => $status->value, 'hide_reason' => $status === ReviewStatus::Hidden ? $reason->value : null,
            ]);
        }
    }
}
