<?php

declare(strict_types=1);

namespace App\Actions\Seller;

use App\Actions\Seller\Data\StoreTimingsData;
use App\Models\Seller;

/** A seller setting its own trading window and minimum order. */
final class UpdateStoreTimingsAction
{
    public function handle(Seller $seller, StoreTimingsData $data): Seller
    {
        $seller->update($data->toAttributes());

        return $seller->refresh();
    }
}
