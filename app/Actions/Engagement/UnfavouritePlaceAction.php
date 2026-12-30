<?php

declare(strict_types=1);

namespace App\Actions\Engagement;

use App\Models\FavouriteStore;
use App\Models\User;

/** Removes one nearby place from a customer's favourites, scoped to the customer. */
final class UnfavouritePlaceAction
{
    public function handle(User $customer, int $placeId): void
    {
        FavouriteStore::query()
            ->forCustomer((int) $customer->id)
            ->where('place_id', $placeId)
            ->delete();
    }
}
