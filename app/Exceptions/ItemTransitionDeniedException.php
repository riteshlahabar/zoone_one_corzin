<?php

declare(strict_types=1);

namespace App\Exceptions;

use App\Enums\ItemStatus;
use RuntimeException;

/** Thrown when a catalog item moderation move is not legal from its current status. */
final class ItemTransitionDeniedException extends RuntimeException
{
    public static function from(ItemStatus $current, ItemStatus $target): self
    {
        return new self(
            "A {$current->label()} item cannot be moved to {$target->label()}."
        );
    }
}
