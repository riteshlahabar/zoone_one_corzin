<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Lodging\LodgingSettings;
use App\Models\LodgingSetting;
use App\Repositories\Contracts\LodgingSettingRepositoryContract;

final class LodgingSettingRepository implements LodgingSettingRepositoryContract
{
    public function forSeller(int $sellerId): ?LodgingSettings
    {
        $row = LodgingSetting::query()->where('seller_id', $sellerId)->first();

        return $row === null ? null : LodgingSettings::fromRow($row);
    }
}
