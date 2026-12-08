<?php

declare(strict_types=1);

namespace App\Actions\Engagement;

use App\Models\User;
use App\Models\WishlistItem;

/**
 * Takes one item off a customer's wishlist. The delete is scoped to the
 * customer, so an item id from the browser can only ever remove that
 * customer's own save. Removing something not saved is a no-op.
 */
final class RemoveFromWishlistAction
{
    public function handle(User $customer, int $itemId): void
    {
        WishlistItem::query()
            ->forCustomer((int) $customer->id)
            ->where('item_id', $itemId)
            ->delete();
    }
}
