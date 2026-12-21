<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Actions\Engagement\PruneItemDailyViewsAction;
use Illuminate\Console\Command;

/** Keeps item_daily_views to the days the popular ranking reads. Nightly, in routes/console.php. */
final class PruneItemDailyViews extends Command
{
    protected $signature = 'item-views:prune';

    protected $description = 'Delete daily item view totals older than the popular products window';

    public function handle(PruneItemDailyViewsAction $prune): int
    {
        $this->info("Pruned {$prune->handle()} old daily view total(s).");

        return self::SUCCESS;
    }
}
