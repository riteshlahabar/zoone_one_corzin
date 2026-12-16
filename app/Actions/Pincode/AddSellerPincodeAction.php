<?php

declare(strict_types=1);

namespace App\Actions\Pincode;

use App\Models\PincodeCentroid;
use App\Support\IndianStates;
use App\Support\Pincode;
use App\Support\PlaceName;
use InvalidArgumentException;

/**
 * A pincode a seller entered, put in the pincode list when it is new there.
 *
 * A row that exists is returned untouched: official data wins over what a
 * seller typed. A new one gets the seller's city and state and no location;
 * `pincodes:import` supplies that later. Call it inside the transaction that
 * saves the store or coverage it belongs to.
 */
final class AddSellerPincodeAction
{
    public function handle(string $pincode, string $city, string $state): PincodeCentroid
    {
        $pincode = Pincode::normalise($pincode);

        if (! Pincode::isValid($pincode)) {
            throw new InvalidArgumentException(Pincode::MESSAGE);
        }

        $known = PincodeCentroid::query()->find($pincode);

        if ($known !== null) {
            return $known;
        }

        // Two sellers may add the same pincode at once: the second insert is
        // ignored, not an error.
        PincodeCentroid::query()->insertOrIgnore([
            'pincode' => $pincode,
            'lat' => null,
            'lng' => null,
            'city' => PlaceName::tidy($city),
            'state' => IndianStates::canonical($state) ?? PlaceName::tidy($state),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // A locking read: on MySQL a plain one could still miss the row the
        // other seller has just committed.
        return PincodeCentroid::query()->sharedLock()->findOrFail($pincode);
    }
}
