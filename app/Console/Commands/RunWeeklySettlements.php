<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Actions\Payout\RunWeeklySettlementsAction;
use Illuminate\Console\Command;

final class RunWeeklySettlements extends Command
{
    protected $signature = 'payouts:weekly';

    protected $description = 'Build each store\'s weekly settlement (minimum ₹500)';

    public function handle(RunWeeklySettlementsAction $action): int
    {
        $r = $action->run();
        $this->info("{$r['built']} settlement(s) built, {$r['skipped']} store(s) under the ₹500 minimum.");

        return self::SUCCESS;
    }
}
