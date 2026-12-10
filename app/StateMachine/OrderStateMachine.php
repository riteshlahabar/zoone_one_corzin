<?php

declare(strict_types=1);

namespace App\StateMachine;

use App\Enums\OrderActor;
use App\Enums\OrderStatus;
use App\Exceptions\OrderTransitionDeniedException;

/**
 * Guards every order status change. Screens and actions ask this class; nothing
 * writes orders.status without passing through assert() first. There is no
 * override: admin moves an order only where TransitionTable names
 * OrderActor::Admin (reinstated 10-12-2026).
 *
 * Deliberately model-free: it reasons about statuses only, so the seller queue,
 * the customer screens and the Razorpay webhook all share one set of rules.
 */
final class OrderStateMachine
{
    public function allows(
        OrderStatus $current,
        OrderStatus $target,
        OrderActor $actor,
    ): bool {
        return TransitionTable::allowsActor($current, $target, $actor);
    }

    /**
     * @throws OrderTransitionDeniedException when the move is illegal outright,
     *                                        or legal but not for this actor.
     */
    public function assert(
        OrderStatus $current,
        OrderStatus $target,
        OrderActor $actor,
    ): void {
        if (! TransitionTable::allows($current, $target)) {
            throw OrderTransitionDeniedException::from($current, $target);
        }

        if (! TransitionTable::allowsActor($current, $target, $actor)) {
            throw OrderTransitionDeniedException::forActor($current, $target, $actor);
        }
    }

    /**
     * Buttons this actor should see on an order sitting at $current.
     *
     * @return list<OrderStatus>
     */
    public function next(OrderStatus $current, OrderActor $actor): array
    {
        return TransitionTable::targetsFor($current, $actor);
    }

    /** A refund is owed once the order dies after money was captured. */
    public function owesRefund(OrderStatus $previous, OrderStatus $target): bool
    {
        if ($previous === OrderStatus::PendingPayment) {
            return false;
        }

        return in_array($target, [
            OrderStatus::Rejected,
            OrderStatus::Cancelled,
        ], true);
    }
}
