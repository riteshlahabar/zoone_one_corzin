<?php

declare(strict_types=1);

namespace App\Actions\Engagement;

use App\Models\ItemDailyView;
use App\Repositories\Contracts\PopularItemRepositoryContract;
use App\Support\IstDate;

/** Deletes the daily view totals that are too old for the popular ranking. */
final class PruneItemDailyViewsAction
{
    /** @return int how many rows were deleted */
    public function handle(): int
    {
        return ItemDailyView::query()
            ->where('viewed_on', '<', IstDate::today()->subDays(PopularItemRepositoryContract::WINDOW_DAYS)->toDateString())
            ->delete();
    }
}
