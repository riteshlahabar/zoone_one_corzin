<?php

declare(strict_types=1);

namespace App\Actions\Engagement;

use App\Models\Item;
use App\Models\User;
use App\Models\WishlistItem;
use App\Support\IstDate;

/**
 * Saves one item to a customer's wishlist. Saving twice is not an error.
 *
 * The caller passes an Item it loaded through
 * ItemRepository::findPubliclyListed(), so a draft or a suspended store's item
 * can never be saved from a smuggled id. insertOrIgnore() rides the unique
 * index, so two quick taps cannot write two rows.
 */
final class SaveToWishlistAction
{
    public function handle(User $customer, Item $item): void
    {
        $now = IstDate::now()->utc();

        WishlistItem::query()->insertOrIgnore([
            'customer_id' => (int) $customer->id,
            'item_id' => (int) $item->id,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }
}
