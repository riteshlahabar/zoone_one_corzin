<?php

declare(strict_types=1);

namespace App\Actions\Seller;

use App\Actions\Seller\Data\StoreDeliveryData;
use App\Models\Seller;

/** A seller setting its own pin location, radius and delivery mode. */
final class UpdateStoreDeliveryAction
{
    public function handle(Seller $seller, StoreDeliveryData $data): Seller
    {
        $seller->update($data->toAttributes());

        return $seller->refresh();
    }
}
