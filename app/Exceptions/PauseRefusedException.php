<?php

declare(strict_types=1);

namespace App\Exceptions;

use App\Models\Item;
use RuntimeException;

/**
 * Thrown when a seller's Pause / Resume is refused. The message is written for
 * the seller to read, because that is where it lands.
 */
final class PauseRefusedException extends RuntimeException
{
    /** ZooneOne deactivated it: only ZooneOne switches it back on. */
    public static function lockedByZooneOne(Item $item): self
    {
        return new self("\"{$item->name}\" was deactivated by ZooneOne, so you cannot pause or resume it. Only ZooneOne can switch it back on.");
    }

    /** Services, packages and options have no Pause of their own. */
    public static function notAProduct(Item $item): self
    {
        return new self("\"{$item->name}\" cannot be paused here.");
    }
}
