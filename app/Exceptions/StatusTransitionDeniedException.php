<?php

declare(strict_types=1);

namespace App\Exceptions;

use App\Enums\SellerStatus;
use RuntimeException;

/** Thrown when a seller status change is not legal from its current status. */
final class StatusTransitionDeniedException extends RuntimeException
{
    public static function from(SellerStatus $current, SellerStatus $target): self
    {
        return new self(
            "A {$current->label()} seller cannot be moved to {$target->label()}."
        );
    }

    /** Reject, suspend and reactivate are told to the seller, so they carry a reason. */
    public static function reasonRequired(SellerStatus $target): self
    {
        return new self("Moving a seller to {$target->label()} needs a written reason.");
    }
}
