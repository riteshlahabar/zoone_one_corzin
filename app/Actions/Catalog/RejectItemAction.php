<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\Actions\Catalog\Concerns\ChangesItemStatus;
use App\Enums\ItemStatus;
use App\Models\Item;
use App\Models\User;

/** Moderation refused. The reason is shown to the seller, so it is required. */
final class RejectItemAction
{
    use ChangesItemStatus;

    public function handle(Item $item, string $reason, User $by): Item
    {
        return $this->applyStatus(
            item: $item,
            target: ItemStatus::Rejected,
            by: $by,
            reason: trim($reason),
        );
    }
}
