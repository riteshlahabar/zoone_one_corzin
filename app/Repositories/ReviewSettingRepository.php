<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\ReviewSetting;
use App\Repositories\Contracts\ReviewSettingRepositoryContract;
use Throwable;

final class ReviewSettingRepository implements ReviewSettingRepositoryContract
{
    public function current(): ReviewSetting
    {
        try {
            $row = ReviewSetting::query()->orderBy('id')->first();
        } catch (Throwable) {
            // Not migrated yet: the storefront still renders on the defaults.
            $row = null;
        }

        return $row ?? new ReviewSetting(ReviewSetting::DEFAULTS);
    }
}
