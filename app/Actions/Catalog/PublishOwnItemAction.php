<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\Actions\Catalog\Concerns\ChangesItemStatus;
use App\Enums\ItemStatus;
use App\Models\Item;
use App\Models\User;
use App\Support\SubscriptionGate;

/**
 * A seller's own item goes live as soon as it is saved — there is no review
 * queue in front of the storefront (decided 09-12-2026) — provided the store
 * holds a running subscription plan (SubscriptionGate). Without one the item
 * is kept as a Draft and the screen asks the seller to pick a plan.
 *
 * Only a Draft or a row still sitting in the old PendingReview queue is
 * published. A Rejected row is ZooneOne's takedown, and a seller saving it
 * again must not undo that, so it is left exactly as it is. A row that is
 * already Published is returned untouched.
 */
final class PublishOwnItemAction
{
    use ChangesItemStatus;

    /** Statuses a seller's save moves to Published. */
    private const PUBLISHABLE = [ItemStatus::Draft, ItemStatus::PendingReview];

    public function __construct(private readonly SubscriptionGate $gate) {}

    public function handle(Item $item, User $by): Item
    {
        if (! $this->publishable($item)) {
            return $item;
        }

        return $this->applyStatus(item: $item, target: ItemStatus::Published, by: $by);
    }

    public function publishable(Item $item): bool
    {
        return in_array($item->status, self::PUBLISHABLE, true)
            && $item->isFiledUnderSubcategory()
            && $this->gate->allowsPublishing((int) $item->seller_id);
    }

    /**
     * Why ZooneOne, not the seller, keeps this row off the storefront — the
     * reason the list shows on a disabled Publish button. Null when nothing
     * but (possibly) the plan stands in the way. PublishOwnItemsAction skips
     * any row with a reason, so the browser cannot get round it.
     */
    public function blockReason(Item $item): ?string
    {
        return match (true) {
            $item->status === ItemStatus::Rejected => 'Taken down by ZooneOne'
                .($item->status_reason ? ': '.$item->status_reason : '').'.',
            (bool) $item->is_stock_blocked => 'Withdrawn from sale by ZooneOne.',
            ! $item->isFiledUnderSubcategory() => 'Choose a subcategory first: edit it and pick one.',
            ! ($item->seller?->status?->canTrade() ?? false) => 'Your store is not approved yet — finish KYC and wait for approval.',
            default => null,
        };
    }

    /** True when this row would go live but for the store's missing plan. */
    public function waitsOnSubscription(Item $item): bool
    {
        return in_array($item->status, self::PUBLISHABLE, true)
            && $item->isFiledUnderSubcategory()
            && ! $this->gate->allowsPublishing((int) $item->seller_id);
    }
}
