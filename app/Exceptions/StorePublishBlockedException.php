<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

/** A decision on a publish request that the domain refuses. The message is safe to show the admin as it is. */
final class StorePublishBlockedException extends RuntimeException
{
    public static function notAdmin(): self
    {
        return new self('Only ZooneOne can approve or reject a store.');
    }

    public static function alreadyDecided(): self
    {
        return new self('This store is not waiting any more: its publish request was already decided.');
    }

    public static function changed(): self
    {
        return new self('The seller sent a new publish request after you opened this page. Nothing was decided: check the store again, then decide.');
    }

    public static function conditionLost(string $why): self
    {
        return new self('This store cannot be published now: '.$why.' Nothing was decided, and the request is still waiting.');
    }
}
