<?php

declare(strict_types=1);

namespace App\Exceptions;

use App\Enums\OrderActor;
use App\Enums\OrderStatus;
use RuntimeException;

/** Thrown when an order move is illegal, or legal but not for this actor. */
final class OrderTransitionDeniedException extends RuntimeException
{
    public static function from(OrderStatus $current, OrderStatus $target): self
    {
        return new self(
            "A {$current->label()} order cannot be moved to {$target->label()}."
        );
    }

    public static function forActor(
        OrderStatus $current,
        OrderStatus $target,
        OrderActor $actor,
    ): self {
        return new self(
            "{$actor->label()} may not move a {$current->label()} order to {$target->label()}."
        );
    }
}
