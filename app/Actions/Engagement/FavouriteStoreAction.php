<?php

declare(strict_types=1);

namespace App\Actions\Engagement;

use App\Models\FavouriteStore;
use App\Models\Seller;
use App\Models\User;
use App\Support\IstDate;

/**
 * Marks one store as a customer's favourite. Doing it twice is not an error.
 *
 * The caller passes a Seller loaded through
 * SellerRepository::findPubliclyListed(), so only an approved store can be
 * favourited.
 */
final class FavouriteStoreAction
{
    public function handle(User $customer, Seller $seller): void
    {
        $now = IstDate::now()->utc();

        FavouriteStore::query()->insertOrIgnore([
            'customer_id' => (int) $customer->id,
            'seller_id' => (int) $seller->id,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }
}
