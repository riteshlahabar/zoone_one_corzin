<?php

declare(strict_types=1);

namespace Modules\Customer\Order\Livewire\Concerns;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Support\IstDate;

/**
 * The four-step progress strip the confirmation, detail and tracking designs
 * all draw, derived from the order's own status.
 *
 * It reads OrderStatus and nothing else: no screen decides where an order has
 * got to, and no screen writes a status. A stopped order (rejected, cancelled,
 * refunded) has no position on the strip, so the views show its reason instead
 * of a half-filled timeline.
 */
trait DerivesOrderProgress
{
    /** The customer-facing stages. Nine internal statuses collapse onto four. */
    private const STAGES = ['Placed', 'Confirmed', 'On the way', 'Delivered'];

    /**
     * @return list<array{label: string, caption: string, state: string, step: string}>
     */
    protected function milestones(Order $order): array
    {
        $reached = $this->reachedStage($order->status);
        $strip = [];

        foreach (self::STAGES as $index => $label) {
            $state = match (true) {
                $index <= $reached => 'done',
                $index === $reached + 1 => 'current',
                default => '',
            };

            $strip[] = [
                'label' => $label,
                'caption' => $this->caption($order, $index, $state),
                'state' => $state,
                'step' => $state === 'done' ? "\u{2713}" : (string) ($index + 1),
            ];
        }

        return $strip;
    }

    /** How far along the strip the order has actually got; -1 is "not started". */
    protected function reachedStage(OrderStatus $status): int
    {
        return match ($status) {
            OrderStatus::Placed => 0,
            OrderStatus::Accepted, OrderStatus::Preparing => 1,
            OrderStatus::Ready, OrderStatus::Dispatched => 2,
            OrderStatus::Delivered => 3,
            default => -1,
        };
    }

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
        return match ($order->status) {
            OrderStatus::PendingPayment => 'Waiting for payment',
            OrderStatus::Placed => 'Sent to the store',
            OrderStatus::Accepted => 'The store has accepted your order',
            OrderStatus::Preparing => 'Your order is being prepared',
            OrderStatus::Ready => 'Packed and ready to leave the store',
            OrderStatus::Dispatched => 'On the way to you',
            OrderStatus::Delivered => 'Delivered successfully',
            OrderStatus::Rejected => 'The store could not take this order',
            OrderStatus::Cancelled => 'Cancelled',
            OrderStatus::Refunded => 'Refunded',
        };
    }

    /** Dates come from the order's own stamps, formatted IST by IstDate. */
    private function caption(Order $order, int $index, string $state): string
    {
        if ($state === 'current') {
            return 'In progress';
        }

        if ($state === '') {
            return 'Pending';
        }

        return match ($index) {
            0 => IstDate::dateTime($order->placed_at) ?: 'Done',
            3 => IstDate::dateTime($order->delivered_at) ?: 'Done',
            default => 'Done',
        };
    }
}
