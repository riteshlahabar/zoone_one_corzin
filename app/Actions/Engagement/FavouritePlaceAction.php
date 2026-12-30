<?php

declare(strict_types=1);

namespace App\Actions\Engagement;

use App\Models\FavouriteStore;
use App\Models\Place;
use App\Models\User;

/**
 * Marks one nearby place as a customer's favourite. Doing it twice is not an
 * error. The caller passes a Place loaded through PlaceRepository::findListed().
 */
final class FavouritePlaceAction
{
    public function handle(User $customer, Place $place): void
    {
        $now = now();

        FavouriteStore::query()->insertOrIgnore([
            'customer_id' => (int) $customer->id,
            'place_id' => (int) $place->id,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }
}
