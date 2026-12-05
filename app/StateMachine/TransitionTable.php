<?php

declare(strict_types=1);

namespace App\StateMachine;

use App\Enums\OrderActor;
use App\Enums\OrderStatus;

/**
 * The one definition of a legal order move. Spec: docs/map/order-state-machine.md.
 * Pure data and lookups — no models, no database, so it stays cheap to test.
 */
final class TransitionTable
{
    /**
     * from => [ target => actors permitted to make that move ].
     *
     * @return array<string, array<string, list<OrderActor>>>
     */
    public static function all(): array
    {
        return [
            OrderStatus::PendingPayment->value => [
                // Capture arrives as a Razorpay webhook, never a screen.
                OrderStatus::Placed->value => [OrderActor::System],
                OrderStatus::Cancelled->value => [OrderActor::Customer, OrderActor::System],
            ],
            OrderStatus::Placed->value => [
                OrderStatus::Accepted->value => [OrderActor::Seller],
                OrderStatus::Rejected->value => [OrderActor::Seller],
                OrderStatus::Cancelled->value => [OrderActor::Customer, OrderActor::Admin],
            ],
            OrderStatus::Accepted->value => [
                OrderStatus::Preparing->value => [OrderActor::Seller],
                OrderStatus::Cancelled->value => [OrderActor::Customer, OrderActor::Admin],
            ],
            OrderStatus::Preparing->value => [
                OrderStatus::Ready->value => [OrderActor::Seller],
                OrderStatus::Cancelled->value => [OrderActor::Customer, OrderActor::Admin],
            ],
            OrderStatus::Ready->value => [
                OrderStatus::Dispatched->value => [OrderActor::Seller],
                OrderStatus::Cancelled->value => [OrderActor::Customer, OrderActor::Admin],
            ],
            // Cancel window closes here: the rider already has the goods.
            OrderStatus::Dispatched->value => [
                OrderStatus::Delivered->value => [OrderActor::Seller],
            ],
            OrderStatus::Rejected->value => [
                OrderStatus::Refunded->value => [OrderActor::System],
            ],
            OrderStatus::Cancelled->value => [
                OrderStatus::Refunded->value => [OrderActor::System],
            ],
            OrderStatus::Delivered->value => [],
            OrderStatus::Refunded->value => [],
        ];
    }

    /** @return list<OrderStatus> Every status reachable from here, any actor. */
    public static function targetsFrom(OrderStatus $current): array
    {
        $targets = [];

        foreach (array_keys(self::all()[$current->value] ?? []) as $value) {
            $targets[] = OrderStatus::from($value);
        }

        return $targets;
    }

    /** @return list<OrderStatus> What this actor alone may move the order to. */
    public static function targetsFor(OrderStatus $current, OrderActor $actor): array
    {
        $targets = [];

        foreach (self::all()[$current->value] ?? [] as $value => $actors) {
            if (in_array($actor, $actors, true)) {
                $targets[] = OrderStatus::from($value);
            }
        }

        return $targets;
    }

    public static function allows(OrderStatus $current, OrderStatus $target): bool
    {
        return isset(self::all()[$current->value][$target->value]);
    }

    public static function allowsActor(
        OrderStatus $current,
        OrderStatus $target,
        OrderActor $actor,
    ): bool {
        $actors = self::all()[$current->value][$target->value] ?? null;

        return $actors !== null && in_array($actor, $actors, true);
    }
}
