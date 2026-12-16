<?php

declare(strict_types=1);

namespace Modules\Customer\Order\Livewire\Concerns;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\OrderStatusEvent;
use App\Support\IstDate;
use DateTimeInterface;

/**
 * The step-by-step strip with a time on every reached step, read from the
 * order_status_events rows ChangesOrderStatus writes with every move.
 *
 * Orders older than that table have no rows; for them placed_at and
 * delivered_at still date their two steps and any step the status proves was
 * passed shows "Done" without a time. A stopped order (rejected, cancelled,
 * refunded) keeps the steps it reached, then its own stop step with time and
 * reason; steps it will never reach are dropped rather than greyed.
 *
 * Expects $order->statusEvents eager loaded (OrderRepository::findForCustomer).
 */
trait DerivesStatusTrail
{
    /** Delivered counts: past it only a refund can happen, and nothing to track. */
    protected function isFinal(OrderStatus $status): bool
    {
        return in_array($status, [
            OrderStatus::Delivered,
            OrderStatus::Rejected,
            OrderStatus::Cancelled,
            OrderStatus::Refunded,
        ], true);
    }

    /**
     * @return list<array{status: OrderStatus, label: string, time: string, reason: ?string, state: string, step: string}>
     */
    protected function statusTrail(Order $order): array
    {
        $firstEvent = [];

        foreach ($order->statusEvents as $event) {
            $firstEvent[$event->to_status->value] ??= $event;
        }

        $path = $this->deliveryPath();
        $reached = $this->reachedIndex($order, $path, $firstEvent);
        $stopped = $this->isStopped($order->status);
        $trail = [];

        foreach ($path as $index => $status) {
            if ($index > $reached && $stopped) {
                break;
            }

            $state = match (true) {
                $index <= $reached => 'done',
                $index === $reached + 1 => 'current',
                default => '',
            };

            $time = $state === 'done' ? $this->pathTime($order, $status, $firstEvent) : null;
            $trail[] = $this->entry($order, $status, $state, $time, null, $index);
        }

        return [...$trail, ...$this->stopEntries($order)];
    }

    /**
     * The "Tracking updates" feed: steps that actually happened, newest first.
     *
     * @param  list<array<string, mixed>>  $trail
     * @return list<array<string, mixed>>
     */
    protected function reachedNewestFirst(array $trail): array
    {
        return array_reverse(array_values(array_filter(
            $trail,
            fn (array $step): bool => in_array($step['state'], ['done', 'stopped'], true),
        )));
    }

    /** @return list<OrderStatus> */
    private function deliveryPath(): array
    {
        return [
            OrderStatus::Placed,
            OrderStatus::Accepted,
            OrderStatus::Preparing,
            OrderStatus::Ready,
            OrderStatus::Dispatched,
            OrderStatus::Delivered,
        ];
    }

    /**
     * The furthest step the order provably passed: its own status, any event,
     * or the placed_at / delivered_at stamps older orders carry.
     *
     * @param  list<OrderStatus>  $path
     * @param  array<string, OrderStatusEvent>  $firstEvent
     */
    private function reachedIndex(Order $order, array $path, array $firstEvent): int
    {
        $reached = -1;

        foreach ($path as $index => $status) {
            if ($status === $order->status || isset($firstEvent[$status->value])) {
                $reached = $index;
            }
        }

        return match (true) {
            $order->delivered_at !== null => count($path) - 1,
            $order->placed_at !== null => max($reached, 0),
            default => $reached,
        };
    }

    /** @param  array<string, OrderStatusEvent>  $firstEvent */
    private function pathTime(Order $order, OrderStatus $status, array $firstEvent): ?DateTimeInterface
    {
        return $firstEvent[$status->value]->created_at ?? match ($status) {
            OrderStatus::Placed => $order->placed_at,
            OrderStatus::Delivered => $order->delivered_at,
            default => null,
        };
    }

    /**
     * Each rejection, cancellation or refund the order went through. An older
     * order with no rows still shows its current stop from status_changed_at.
     *
     * @return list<array{status: OrderStatus, label: string, time: string, reason: ?string, state: string, step: string}>
     */
    private function stopEntries(Order $order): array
    {
        $stops = $order->statusEvents
            ->filter(fn (OrderStatusEvent $event): bool => $this->isStopped($event->to_status))
            ->map(fn (OrderStatusEvent $event): array => $this->entry(
                $order, $event->to_status, 'stopped', $event->created_at, $event->reason, 0,
            ))
            ->values()
            ->all();

        if ($stops === [] && $this->isStopped($order->status)) {
            $stops[] = $this->entry($order, $order->status, 'stopped', $order->status_changed_at, $order->status_reason, 0);
        }

        return $stops;
    }

    /** @return array{status: OrderStatus, label: string, time: string, reason: ?string, state: string, step: string} */
    private function entry(Order $order, OrderStatus $status, string $state, ?DateTimeInterface $time, ?string $reason, int $index): array
    {
        return [
            'status' => $status,
            'label' => $status->label($order->delivery_type),
            'time' => IstDate::dateTime($time),
            'reason' => filled($reason) ? $reason : null,
            'state' => $state,
            'step' => match ($state) {
                'done' => "\u{2713}",
                'stopped' => "\u{2715}",
                default => (string) ($index + 1),
            },
        ];
    }
}
