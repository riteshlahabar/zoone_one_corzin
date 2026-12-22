<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\Enums\ItemKind;
use App\Exceptions\PauseRefusedException;
use App\Models\Item;

/**
 * The seller's Pause on a product or dish (as on Meesho): hidden from
 * customers for a while, not deleted, and switched back on later.
 *
 * Only is_paused moves. Status, approval, stock and ZooneOne's deactivation
 * are left exactly as they are, so no change waits for approval and resuming
 * brings the row back as it was. Its options follow it through
 * Item::isPaused(). A row ZooneOne deactivated is locked: the seller can
 * neither pause nor resume it.
 *
 * The caller passes a row already scoped to the signed-in store.
 */
final class PauseOwnItemAction
{
    /** @throws PauseRefusedException */
    public function handle(Item $item, bool $paused): Item
    {
        if ($item->kind !== ItemKind::Product || $item->parent_item_id !== null) {
            throw PauseRefusedException::notAProduct($item);
        }

        if ($item->is_stock_blocked) {
            throw PauseRefusedException::lockedByZooneOne($item);
        }

        $item->forceFill(['is_paused' => $paused])->save();

        return $item->refresh();
    }
}
