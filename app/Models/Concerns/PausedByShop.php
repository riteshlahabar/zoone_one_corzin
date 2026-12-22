<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use App\Models\Item;

/**
 * The seller's own Pause (is_paused): a product or dish hidden from customers
 * for a while without being deleted. It is the shop's switch alone, apart
 * from its stock flag and from ZooneOne's deactivation (is_stock_blocked), so
 * it never changes the status, the approval or the admin's decision.
 *
 * Only the product row carries it. Its options (sizes, portions) follow the
 * product here rather than holding a copy, so an option added while the
 * product is paused is paused too.
 *
 * @mixin Item
 */
trait PausedByShop
{
    /** What a customer reads on a cart line, a wishlist card and the seller's boards. */
    public const PAUSED_REASON = 'Paused by the shop';

    public function isPaused(): bool
    {
        if ($this->is_paused) {
            return true;
        }

        return $this->parent_item_id !== null && (bool) $this->parent?->is_paused;
    }
}
