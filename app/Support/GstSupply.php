<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\Seller;
use App\Repositories\Contracts\PincodeRepositoryContract;

/**
 * Intra-state (CGST + SGST) or inter-state (IGST): the store's state against
 * the place of supply — the delivery pincode's state, or the store itself for
 * a pickup. An unknown delivery state is treated as intra-state, which is
 * what a hyperlocal sale almost always is.
 */
final class GstSupply
{
    public const INTRA = 'intra';

    public const INTER = 'inter';

    public function __construct(private readonly PincodeRepositoryContract $pincodes) {}

    public function for(Seller $seller, ?string $deliveryPincode): string
    {
        $state = $deliveryPincode === null ? null : $this->pincodes->centroid($deliveryPincode)?->state;

        if ($state === null || trim((string) $seller->state) === '') {
            return self::INTRA;
        }

        return strcasecmp(trim($state), trim((string) $seller->state)) === 0 ? self::INTRA : self::INTER;
    }
}
