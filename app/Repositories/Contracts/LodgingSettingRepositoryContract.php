<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Lodging\LodgingSettings;

interface LodgingSettingRepositoryContract
{
    /** Null for a lodge that never saved any: it takes no bookings yet. */
    public function forSeller(int $sellerId): ?LodgingSettings;
}
