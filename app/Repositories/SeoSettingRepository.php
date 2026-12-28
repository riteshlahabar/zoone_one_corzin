<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\SeoSetting;
use App\Repositories\Contracts\SeoSettingRepositoryContract;
use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * The home page reads this row on every visit, so its attributes are cached
 * forever, the same way as BusinessSettingRepository. The writer calls
 * forget(). A missing table counts as nothing saved.
 */
final class SeoSettingRepository implements SeoSettingRepositoryContract
{
    private const CACHE_KEY = 'seo_settings.row';

    public function current(): ?SeoSetting
    {
        try {
            // [] stands for "no row": a null would never be cached.
            $attributes = Cache::rememberForever(
                self::CACHE_KEY,
                fn (): array => $this->stored()?->getAttributes() ?? [],
            );
        } catch (Throwable) {
            $attributes = [];
        }

        return $attributes === [] ? null : (new SeoSetting)->newFromBuilder($attributes);
    }

    public function stored(): ?SeoSetting
    {
        return SeoSetting::query()->orderBy('id')->first();
    }

    public function forget(): void
    {
        Cache::forget(self::CACHE_KEY);
    }
}
