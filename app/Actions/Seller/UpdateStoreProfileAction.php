<?php

declare(strict_types=1);

namespace App\Actions\Seller;

use App\Actions\Pincode\AddSellerPincodeAction;
use App\Actions\Seller\Data\StoreProfileData;
use App\Models\PincodeCentroid;
use App\Models\Seller;
use App\Repositories\Contracts\PincodeRepositoryContract;
use Illuminate\Support\Facades\DB;

/**
 * A seller editing its own store identity and address.
 *
 * Narrower than UpdateSellerZoneAction on purpose: that one is the admin
 * changing serviceability, this one is the shop correcting its own details.
 */
final class UpdateStoreProfileAction
{
    public function __construct(
        private readonly PincodeRepositoryContract $pincodes,
        private readonly AddSellerPincodeAction $addPincode,
    ) {}

    public function handle(Seller $seller, StoreProfileData $data): Seller
    {
        return DB::transaction(function () use ($seller, $data): Seller {
            $place = $this->addPincode->handle($data->pincode, $data->city, $data->state);

            $seller->update([...$data->toAttributes(), ...$this->locationAt($seller, $place)]);
            // The GSTIN is the seller account's, shared by every store of it.
            $seller->account()->firstOrFail()->update(['gstin' => $data->gstin]);

            return $seller->refresh();
        });
    }

    /**
     * The map location follows the pincode, unless the seller set its own pin
     * on the Delivery zone screen: that one is kept.
     *
     * @return array{lat?: ?float, lng?: ?float}
     */
    private function locationAt(Seller $seller, PincodeCentroid $place): array
    {
        if ($seller->hasLocation() && ((string) $seller->pincode === (string) $place->pincode || $this->hasOwnPin($seller))) {
            return [];
        }

        return ['lat' => $place->lat, 'lng' => $place->lng];
    }

    private function hasOwnPin(Seller $seller): bool
    {
        $old = $this->pincodes->located((string) $seller->pincode);

        return $old === null
            || abs((float) $seller->lat - (float) $old->lat) > 0.000001
            || abs((float) $seller->lng - (float) $old->lng) > 0.000001;
    }
}
