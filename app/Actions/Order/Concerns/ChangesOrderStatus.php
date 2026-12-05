<?php

declare(strict_types=1);

namespace App\Actions\Order\Concerns;

use App\Enums\OrderActor;
use App\Enums\OrderStatus;
use App\Exceptions\OrderTransitionDeniedException;
use App\Models\Order;
use App\Models\User;
use App\StateMachine\OrderStateMachine;
use App\Support\IstDate;
use Carbon\CarbonImmutable;

/**
 * The mechanics every order move shares: ask the state machine, stamp the
 * audit columns, save. The decision itself stays in its own Action.
 *
 * This is the only writer of orders.status in the application. The constructor
 * comes from here too, so no Action can be built without the machine.
 */
trait ChangesOrderStatus
{
    public function __construct(private readonly OrderStateMachine $machine) {}

    /** @throws OrderTransitionDeniedException */
    private function applyStatus(
        Order $order,
        OrderStatus $target,
        OrderActor $actor,
        ?User $by = null,
        ?string $reason = null,
    ): Order {
        $this->machine->assert($order->status, $target, $actor);

        return $this->write($order, $target, $by, $reason);
    }

    /**
     * The admin override. Bypasses TransitionTable by design; the machine still
     * insists on a reason and refuses a no-op move.
     *
     * @throws OrderTransitionDeniedException
     */
    private function forceStatus(
        Order $order,
        OrderStatus $target,
        User $by,
        string $reason,
    ): Order {
        return $this->write(
            $order,
            $target,
            $by,
            $this->machine->force($order->status, $target, $reason),
        );
    }

    private function write(
        Order $order,
        OrderStatus $target,
        ?User $by,
        ?string $reason,
    ): Order {
        $now = IstDate::now();

        $order->forceFill([
            'status' => $target->value,
            'status_reason' => $reason,
            'status_changed_at' => $now,
            'status_changed_by' => $by?->id,
            ...$this->stampsFor($order, $target, $now),
        ])->save();

        return $order->refresh();
    }

    /**
     * placed_at and delivered_at are written once, by the move that earns them.
     *
     * Only once: an admin forcing a status backwards and forwards again would
     * otherwise reset the day an order was placed or received, and a payout run
     * reads delivered_at as the settlement date.
     *
     * @return array<string, mixed>
     */
    private function stampsFor(Order $order, OrderStatus $target, CarbonImmutable $now): array
    {
        return match (true) {
            $target === OrderStatus::Placed && $order->placed_at === null => ['placed_at' => $now],
            $target === OrderStatus::Delivered && $order->delivered_at === null => ['delivered_at' => $now],
            default => [],
        };
    }

    /**
     * Rejection, cancellation and force all owe the customer an explanation.
     *
     * @throws OrderTransitionDeniedException
     */
    private function requireReason(?string $reason, string $message): string
    {
        $reason = trim((string) $reason);

        if ($reason === '') {
            throw new OrderTransitionDeniedException($message);
        }

        return $reason;
    }
}
