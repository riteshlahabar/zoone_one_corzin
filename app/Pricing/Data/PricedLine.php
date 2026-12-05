<?php

declare(strict_types=1);

namespace App\Pricing\Data;

use App\Models\CartLine;
use App\Models\Item;
use App\Support\Money;

/**
 * One cart line priced from the catalog as it stands right now.
 *
 * unavailableReason is the item's own answer: a line whose item went out of
 * stock, was unpublished or was pulled by admin stays in the cart and stays
 * visible, but is left out of every total and blocks placement until the
 * customer removes it.
 */
final readonly class PricedLine
{
    public function __construct(
        public int $cartLineId,
        public Item $item,
        public int $quantity,
        public Money $unitPrice,
        public Money $lineTotal,
        public ?string $unavailableReason,
    ) {}

    public static function fromCartLine(CartLine $line): self
    {
        $item = $line->item;
        $quantity = (int) $line->quantity;

        return new self(
            cartLineId: (int) $line->id,
            item: $item,
            quantity: $quantity,
            unitPrice: $item->price(),
            lineTotal: $item->price()->multiply($quantity),
            unavailableReason: $item->unavailableReason(),
        );
    }

    public function isAvailable(): bool
    {
        return $this->unavailableReason === null;
    }
}
