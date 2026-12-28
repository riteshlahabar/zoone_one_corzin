<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\Actions\Catalog\Concerns\ChangesItemStatus;
use App\Enums\ItemStatus;
use App\Models\Item;
use App\Models\Seller;
use App\Models\User;
use App\Support\IstDate;
use App\Support\ItemFiling;

/**
 * What a seller's save does to the item's status.
 *
 * A product or food item goes to ZooneOne for approval (owner, 21-12-2026):
 * a new one, or a rejected one saved again, becomes PendingReview, and only
 * ApproveProductAction publishes it. One that is already waiting keeps its
 * place in the queue; an approved one is untouched, since its changes are
 * staged by SaveApprovedProductAction.
 *
 * A service is not reviewed: it is Published as soon as it is saved. Either
 * way customers see it only while its store is published, and an earlier
 * admin withdrawal (is_stock_blocked) still holds.
 */
final class PublishOwnItemAction
{
    use ChangesItemStatus;

    /** Statuses a seller's save moves on. */
    private const UNPUBLISHED = [ItemStatus::Draft, ItemStatus::PendingReview, ItemStatus::Rejected];

    public function handle(Item $item, User $by): Item
    {
        if (! $this->publishable($item)) {
            return $item;
        }

        return $item->needsApproval()
            ? $this->sendForApproval($item, $by)
            : $this->applyStatus(item: $item, target: ItemStatus::Published, by: $by);
    }

    public function publishable(Item $item): bool
    {
        return in_array($item->status, self::UNPUBLISHED, true)
            // A variation follows its product; it is never sent on its own.
            && (! $item->needsApproval() || $item->parent_item_id === null)
            && ItemFiling::allows(Seller::query()->findOrFail($item->seller_id), (int) $item->category_id)
            && $this->hasSomethingToSell($item);
    }

    private function sendForApproval(Item $item, User $by): Item
    {
        if ($item->status === ItemStatus::PendingReview) {
            return $item;
        }

        // A listing ZooneOne deactivated keeps the reason it was given for that.
        $item = $this->applyStatus($item, ItemStatus::PendingReview, $by, $item->is_stock_blocked ? $item->status_reason : null);
        $item->forceFill(['approval_requested_at' => IstDate::now()])->save();

        return $item;
    }

    /** A Variable product sells only through its variations (point 19). */
    private function hasSomethingToSell(Item $item): bool
    {
        return ! $item->isVariable() || $item->variants()->exists();
    }
}
