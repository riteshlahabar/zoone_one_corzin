<?php

declare(strict_types=1);

namespace App\Actions\Pincode;

use App\Models\Seller;
use App\Repositories\Contracts\PincodeRepositoryContract;
use Illuminate\Support\Collection;

/**
 * Gives stores that have no map location the one of their pincode, once the
 * official list has supplied it. A store that has a location keeps it.
 */
final class FillStoreLocationsAction
{
    private const CHUNK = 200;

    public function __construct(private readonly PincodeRepositoryContract $pincodes) {}

    /** @return int how many stores were placed */
    public function handle(): int
    {
        $filled = 0;

        Seller::query()->withoutLocation()->select(['id', 'pincode', 'lat', 'lng'])
            ->chunkById(self::CHUNK, function (Collection $stores) use (&$filled): void {
                foreach ($stores->groupBy('pincode') as $pincode => $group) {
                    $place = $this->pincodes->located((string) $pincode);

                    if ($place !== null) {
                        $filled += Seller::query()->whereKey($group->modelKeys())
                            ->update(['lat' => $place->lat, 'lng' => $place->lng]);
                    }
                }
            });

        return $filled;
    }
}
