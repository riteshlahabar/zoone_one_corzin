<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\BusinessSetting;
use App\Repositories\Contracts\BusinessSettingRepositoryContract;
use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * Every storefront request reads these settings (header, footer, the
 * maintenance gate), so the row's attributes are cached forever in the
 * configured store — `database` in production — and memoised per request.
 * The writer calls forget(). A missing table falls back to the defaults, the
 * same way ReviewSettingRepository does.
 */
final class BusinessSettingRepository implements BusinessSettingRepositoryContract
{
    private const CACHE_KEY = 'business_settings.row';

    private ?BusinessSetting $memo = null;

    public function current(): BusinessSetting
    {
        if ($this->memo !== null) {
            return $this->memo;
        }

        try {
            // [] stands for "no row": a null would never be cached.
            $attributes = Cache::rememberForever(
                self::CACHE_KEY,
                fn (): array => BusinessSetting::query()->orderBy('id')->first()?->getAttributes() ?? [],
            );
        } catch (Throwable) {
            $attributes = [];
        }

        $setting = new BusinessSetting;

        if ($attributes === []) {
            $setting->fill(BusinessSetting::DEFAULTS);
        } else {
            $setting->setRawAttributes($attributes, true);
            $setting->exists = true;
        }

        return $this->memo = $setting;
    }

    public function stored(): ?BusinessSetting
    {
        return BusinessSetting::query()->orderBy('id')->first();
    }

    public function forget(): void
    {
        Cache::forget(self::CACHE_KEY);
        $this->memo = null;
    }
}
