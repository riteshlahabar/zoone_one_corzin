<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Actions\Subscription\RenewSubscriptionAction;
use App\Actions\Subscription\SubscriptionLifecycleAction;
use Illuminate\Console\Command;

/** Requirements 6.9 and 6.13–6.16: renew (simulated gateway), remind, enforce the grace period. */
final class SubscriptionHousekeeping extends Command
{
    protected $signature = 'subscriptions:housekeeping';

    protected $description = 'Renew, remind 7 days before expiry, and unpublish stores after the grace period';

    public function handle(RenewSubscriptionAction $renew, SubscriptionLifecycleAction $lifecycle): int
    {
        $renewed = $renew->runSimulated();
        $reminded = $lifecycle->remind();
        $unpublished = $lifecycle->enforce();

        $this->info("{$renewed} renewed, {$reminded} reminded, {$unpublished} store(s) unpublished.");

        return self::SUCCESS;
    }
}
