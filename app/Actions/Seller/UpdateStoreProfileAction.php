<?php

declare(strict_types=1);

namespace App\Actions\Seller;

use App\Actions\Pincode\AddSellerPincodeAction;
use App\Actions\Seller\Data\StoreProfileData;
use App\Models\PincodeCentroid;
use App\Models\Seller;
use App\Support\ShopPin;
use Illuminate\Support\Facades\DB;

/**
 * A seller editing its own store: identity, address, place on the map and how
 * customers get their order.
 *
 * Narrower than UpdateSellerZoneAction on purpose: that one is the admin
 * changing serviceability, this one is the shop correcting its own details.
 */
final class UpdateStoreProfileAction
{
    public function __construct(
        private readonly ShopPin $pin,
        private readonly AddSellerPincodeAction $addPincode,
    ) {}

    public function handle(Seller $seller, StoreProfileData $data): Seller
    {
        return DB::transaction(function () use ($seller, $data): Seller {
            $place = $this->addPincode->handle($data->pincode, $data->city, $data->state);

            $seller->update([...$data->toAttributes(), ...$this->location($seller, $data, $place)]);
            // The GSTIN is the seller account's, shared by every store of it.
            $seller->account()->firstOrFail()->update(['gstin' => $data->gstin]);

            return $seller->refresh();
        });
    }

    /**
     * A pin the form moved wins. One it left alone follows a new pincode,
     * unless it is the shop's own: that one stays. Otherwise nothing is
     * written, so an unchanged form never touches the position.
     *
     * @return array{lat?: float|string|null, lng?: float|string|null}
     */
    private function location(Seller $seller, StoreProfileData $data, PincodeCentroid $place): array
    {
        if ($data->lat !== null && $data->lng !== null
            && (! $seller->hasLocation() || ! ShopPin::samePlace($data->lat, $data->lng, $seller->lat, $seller->lng))) {
            return ['lat' => $data->lat, 'lng' => $data->lng];
        }

        if ($seller->hasLocation() && ((string) $seller->pincode === (string) $place->pincode || $this->pin->isOwn($seller))) {
            return [];
        }

        return ['lat' => $place->lat, 'lng' => $place->lng];
    }
}
