<?php

declare(strict_types=1);

namespace App\Pricing\Data;

use App\Enums\ItemKind;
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
    private const SERVICE = 'This is a service. Remove it and book it from its service page';

    public function __construct(
        public int $cartLineId,
        public Item $item,
        public int $quantity,
        public Money $unitPrice,
        public Money $lineTotal,
        public ?string $unavailableReason,
        // The customer's tick: only ticked lines are priced into the totals.
        public bool $selected = true,
    ) {}

    /** @param  bool|null  $selected  forces the tick (Buy Now); null reads the stored one */
    public static function fromCartLine(CartLine $line, ?bool $selected = null): self
    {
        $item = $line->item;
        $quantity = (int) $line->quantity;

        return new self(
            cartLineId: (int) $line->id,
            item: $item,
            quantity: $quantity,
            unitPrice: $item->price(),
            lineTotal: $item->price()->multiply($quantity),
            // A service left in a basket from before is booked on its own page.
            unavailableReason: $item->kind === ItemKind::Service ? self::SERVICE : $item->unavailableReason(),
            // Unset only on a row not read back yet; the column defaults to ticked.
            selected: $selected ?? (bool) ($line->selected ?? true),
        );
    }

    public function isAvailable(): bool
    {
        return $this->unavailableReason === null;
    }
}
