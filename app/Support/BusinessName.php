<?php

declare(strict_types=1);

namespace App\Support;

use App\Repositories\Contracts\BusinessSettingRepositoryContract;

/**
 * The name the marketplace signs itself with: Business settings first, the
 * brand when that is blank. Never config('app.name'), which is the
 * framework's name on any install that left APP_NAME alone.
 */
final class BusinessName
{
    public const FALLBACK = 'ZooneOne';

    public static function current(): string
    {
        $name = trim((string) app(BusinessSettingRepositoryContract::class)->current()->business_name);

        return $name !== '' ? $name : self::FALLBACK;
    }
}
