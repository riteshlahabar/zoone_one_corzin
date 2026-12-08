<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Actions\Seller\DeactivateInactiveSellerAction;
use App\Exceptions\StatusTransitionDeniedException;
use App\Models\Seller;
use App\Repositories\Contracts\SellerActivityRepositoryContract;
use App\Support\IstDate;
use Illuminate\Console\Command;

/**
 * The inactivity sweep. Moves every approved store whose owner has not opened
 * the seller panel for config('seller.inactivity.days') to
 * SellerStatus::Inactive, which stops it trading until an admin verifies the
 * store and reactivates it.
 *
 * Scheduled nightly in routes/console.php. Idempotent: a store it has already
 * deactivated is no longer approved, so a second run in the same night — or a
 * cron that fires twice — changes nothing.
 */
final class DeactivateInactiveSellers extends Command
{
    protected $signature = 'sellers:deactivate-inactive
                            {--days= : Override the inactivity window, in days}
                            {--dry-run : List the stores that would be deactivated and change nothing}';

    protected $description = 'Deactivate approved sellers whose panel has not been used for a month';

    public function handle(
        SellerActivityRepositoryContract $activity,
        DeactivateInactiveSellerAction $deactivate,
    ): int {
        $days = $this->days();

        if ($days < 1) {
            $this->error('The inactivity window must be at least one day.');

            return self::FAILURE;
        }

        $cutoff = IstDate::now()->subDays($days);
        $dryRun = (bool) $this->option('dry-run');
        $swept = 0;

        foreach ($activity->idleApprovedStores($cutoff) as $seller) {
            $this->line($this->describe($seller));

            if ($dryRun) {
                $swept++;

                continue;
            }

            try {
                $deactivate->handle($seller, $days);
                $swept++;
            } catch (StatusTransitionDeniedException $e) {
                // Something changed this store's status between the query and
                // here. Report it and carry on; the next run picks it up.
                $this->warn("  skipped #{$seller->id}: {$e->getMessage()}");
            }
        }

        $this->info($dryRun
            ? "{$swept} store(s) idle since ".IstDate::date($cutoff).'; nothing changed.'
            : "{$swept} store(s) deactivated for inactivity since ".IstDate::date($cutoff).'.');

        return self::SUCCESS;
    }

    /** The option wins over the config so one-off sweeps need no deploy. */
    private function days(): int
    {
        $override = $this->option('days');

        return $override === null
            ? (int) config('seller.inactivity.days', 30)
            : (int) $override;
    }

    private function describe(Seller $seller): string
    {
        return "#{$seller->id} {$seller->store_name} — last active "
            .IstDate::dateTime($seller->last_active_at);
    }
}
