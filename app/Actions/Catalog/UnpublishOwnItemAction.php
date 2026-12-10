<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\Actions\Catalog\Concerns\CarriesStatusToChildren;
use App\Enums\ItemStatus;
use App\Models\Item;
use App\Models\User;
use App\Support\IstDate;

/**
 * A seller takes its own live item off the storefront: Published goes back
 * to Draft. Stock, prices and variants stay exactly as they are, and its
 * variants or package tiers follow it back to Draft.
 *
 * Needs no subscription plan — taking something down is always allowed.
 * Only a Published row moves; a Rejected row is ZooneOne's decision and is
 * never touched. The status enum's transition table is not used because it
 * describes moderation; this is the seller's own withdrawal.
 *
 * The item is taken as given: a seller screen MUST load it through
 * ItemRepositoryContract::findForSeller() first.
 */
final class UnpublishOwnItemAction
{
    use CarriesStatusToChildren;

    public function unpublishable(Item $item): bool
    {
        return $item->status === ItemStatus::Published;
    }

    public function handle(Item $item, User $by): Item
    {
        if (! $this->unpublishable($item)) {
            return $item;
        }

        $item->forceFill([
            'status' => ItemStatus::Draft->value,
            'status_reason' => null,
            'status_changed_at' => IstDate::now(),
            'status_changed_by' => $by->id,
        ])->save();

        $this->carryStatusToChildren($item);

        return $item->refresh();
    }
}
