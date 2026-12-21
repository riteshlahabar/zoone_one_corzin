<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

/** An approval decision the domain refuses. The message is safe to show the admin as it is. */
final class ApprovalBlockedException extends RuntimeException
{
    /** The product must be read again before deciding. */
    public const CHANGED = 1;

    /** Nothing is left to decide on this product. */
    public const DECIDED = 2;

    /** It can only be rejected as it stands. */
    public const CANNOT_APPLY = 3;

    public static function notAdmin(): self
    {
        return new self('Only ZooneOne can approve or reject a product.');
    }

    public static function changed(): self
    {
        return new self('The seller changed this product after you opened it. Nothing was decided: check it again below, then decide.', self::CHANGED);
    }

    public static function alreadyDecided(): self
    {
        return new self('This product is not waiting any more: it was already decided, or its seller withdrew the change.', self::DECIDED);
    }

    public static function cannotApply(string $why): self
    {
        return new self('This cannot be approved as it is: '.$why.' Reject it with that reason, so the seller can correct it.', self::CANNOT_APPLY);
    }
}
