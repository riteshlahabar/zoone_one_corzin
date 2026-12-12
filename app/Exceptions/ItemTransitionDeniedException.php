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

    public static function needsSubcategory(): self
    {
        return new self('This item is not under a subcategory of its store\'s category yet. The seller must choose one first.');
    }
}
