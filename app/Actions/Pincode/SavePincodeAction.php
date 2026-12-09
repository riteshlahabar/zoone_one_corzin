<?php

declare(strict_types=1);

namespace App\Actions\Pincode;

use App\Models\PincodeCentroid;

/**
 * Adds or corrects one pincode on the map. Keyed by the pincode itself, so
 * saving an existing one updates it. Input is validated by the screen.
 */
final class SavePincodeAction
{
    public function handle(string $pincode, float $lat, float $lng, string $city, string $state): PincodeCentroid
    {
        return PincodeCentroid::query()->updateOrCreate(
            ['pincode' => $pincode],
            ['lat' => $lat, 'lng' => $lng, 'city' => trim($city), 'state' => trim($state)],
        );
    }
}
