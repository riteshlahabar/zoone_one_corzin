<?php

declare(strict_types=1);

namespace App\Actions\Catalog\Concerns;

use App\Enums\ItemStatus;
use App\Exceptions\ItemTransitionDeniedException;
use App\Models\Item;
use App\Models\User;
use App\Support\IstDate;

/**
 * The mechanics every moderation decision shares: legality check, audit stamp,
 * save. The decision itself stays in its own Action.
 */
trait ChangesItemStatus
{
    /** @throws ItemTransitionDeniedException */
    private function applyStatus(
        Item $item,
        ItemStatus $target,
        User $by,
        ?string $reason = null,
    ): Item {
        $current = $item->status;

        if (! in_array($target, $current->allowedTransitions(), true)) {
            throw ItemTransitionDeniedException::from($current, $target);
        }

        $item->forceFill([
            'status' => $target->value,
            'status_reason' => $reason,
            'status_changed_at' => IstDate::now(),
            'status_changed_by' => $by->id,
        ])->save();

        return $item->refresh();
    }
}
