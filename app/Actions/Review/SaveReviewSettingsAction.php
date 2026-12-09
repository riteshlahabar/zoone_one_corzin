<?php

declare(strict_types=1);

namespace App\Actions\Review;

use App\Models\ReviewSetting;

/** Writes the single review-settings row. Input is validated by the screen. */
final class SaveReviewSettingsAction
{
    public function handle(float $minAverage, int $minReviews, int $storeLimit): ReviewSetting
    {
        $row = ReviewSetting::query()->orderBy('id')->first() ?? new ReviewSetting;

        $row->fill([
            // Tenths of a star: 4.0 → 40. Rounded, never truncated.
            'home_min_average_tenths' => (int) round($minAverage * 10),
            'home_min_reviews' => $minReviews,
            'home_store_limit' => $storeLimit,
        ])->save();

        return $row;
    }
}
