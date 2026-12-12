<?php

declare(strict_types=1);

namespace App\Actions\Seller;

use App\Actions\Seller\Data\StoreProfileData;
use App\Models\Seller;
use Illuminate\Support\Facades\DB;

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
        return DB::transaction(function () use ($seller, $data): Seller {
            $seller->update($data->toAttributes());
            // The GSTIN is the seller account's, shared by every store of it.
            $seller->account()->firstOrFail()->update(['gstin' => $data->gstin]);

            return $seller->refresh();
        });
    }
}
