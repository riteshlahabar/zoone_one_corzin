<?php

declare(strict_types=1);

namespace App\Exceptions;

use App\Models\CartLine;
use App\Models\Item;
use RuntimeException;

/**
 * Thrown when a cart write is refused. The message is written for the customer
 * to read, because that is where it lands.
 */
final class CartLineDeniedException extends RuntimeException
{
    public static function itemUnavailable(Item $item): self
    {
        $reason = $item->unavailableReason() ?? 'Not available';

        return new self("{$item->name} is not available right now — {$reason}.");
    }

    /** A service needs a date and a slot, which only its booking page asks for. */
    public static function bookedNotBought(Item $item): self
    {
        return new self("{$item->name} is a service. Book it from its service page to choose a date and time.");
    }

    public static function quantityOutOfRange(int $quantity): self
    {
        return new self(
            "A quantity of {$quantity} is not allowed — choose between 1 and "
            .CartLine::MAX_QUANTITY.'.'
        );
    }

    /** The store stopped trading while the basket sat there. */
    public static function storeNotTrading(string $storeName): self
    {
        return new self("{$storeName} is not taking orders at the moment.");
    }

    /** The seller caps how many of this item one order may hold. */
    public static function overOrderLimit(Item $item, int $limit): self
    {
        return new self("You can buy at most {$limit} of {$item->name} in one order.");
    }

    public static function notEnoughStock(Item $item): self
    {
        return new self("Only {$item->stock_qty} of {$item->name} left.");
    }
}
