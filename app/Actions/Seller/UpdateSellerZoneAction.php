<?php

declare(strict_types=1);

namespace App\Actions\Seller;

use App\Actions\Seller\Data\SellerZoneData;
use App\Models\Seller;

final class UpdateSellerZoneAction
{
    public function handle(Seller $seller, SellerZoneData $data): Seller
    {
        $seller->update($data->toAttributes());

        return $seller->refresh();
    }
}
