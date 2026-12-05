<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\Actions\Catalog\Concerns\ChangesItemStatus;
use App\Enums\ItemStatus;
use App\Models\Item;
use App\Models\User;

/** Moderation approved: the item may now be sold, subject to its stock flags. */
final class PublishItemAction
{
    use ChangesItemStatus;

    public function handle(Item $item, User $by): Item
    {
        return $this->applyStatus(
            item: $item,
            target: ItemStatus::Published,
            by: $by,
        );
    }
}
