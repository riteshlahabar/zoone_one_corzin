<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A quantity against a catalog item. The price is the item's, read live.
 * `selected` is the customer's tick: only ticked lines go to checkout, the
 * rest stay in the cart for later.
 */
#[Fillable(['item_id', 'quantity', 'selected'])]
class CartLine extends Model
{
    /**
     * The per-line ceiling. quantity is an unsigned smallint on both this table
     * and order_lines, and items carry a stock flag rather than a count, so
     * there is nothing else to stop a basket of 70,000 units.
     */
    public const MAX_QUANTITY = 99;

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'selected' => 'boolean',
        ];
    }

    public function cart(): BelongsTo
    {
        return $this->belongsTo(Cart::class);
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }
}
