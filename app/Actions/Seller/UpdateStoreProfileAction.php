<?php

declare(strict_types=1);

namespace App\Actions\Seller;

use App\Actions\Seller\Data\StoreProfileData;
use App\Models\Seller;

/**
 * A seller editing its own store identity and address.
 *
 * Narrower than UpdateSellerZoneAction on purpose: that one is the admin
 * changing serviceability, this one is the shop correcting its own details.
 */
final class UpdateStoreProfileAction
{
    public function handle(Seller $seller, StoreProfileData $data): Seller
    {
        $seller->update($data->toAttributes());

        return $seller->refresh();
    }
}
