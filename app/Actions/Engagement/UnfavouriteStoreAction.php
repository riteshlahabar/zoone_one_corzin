<?php

declare(strict_types=1);

namespace App\Actions\Engagement;

use App\Models\FavouriteStore;
use App\Models\User;

/** Removes one store from a customer's favourites, scoped to the customer. */
final class UnfavouriteStoreAction
{
    public function handle(User $customer, int $sellerId): void
    {
        FavouriteStore::query()
            ->forCustomer((int) $customer->id)
            ->where('seller_id', $sellerId)
            ->delete();
    }
}
