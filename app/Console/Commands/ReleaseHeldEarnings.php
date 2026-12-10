<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Actions\Wallet\ReleaseHeldEarningsAction;
use Illuminate\Console\Command;

/**
 * Releases online-order earnings whose return window has closed. Scheduled
 * every five minutes in routes/console.php; idempotent, so a cron that fires
 * twice or a manual run changes nothing extra.
 */
final class ReleaseHeldEarnings extends Command
{
    protected $signature = 'wallet:release-holds';

    protected $description = 'Release held seller earnings whose return window has closed';

    public function handle(ReleaseHeldEarningsAction $release): int
    {
        $this->info($release->handle().' held earning(s) released.');

        return self::SUCCESS;
    }
}
