<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Actions\Payment\CancelUnpaidAction;
use Illuminate\Console\Command;

final class CancelUnpaidPayments extends Command
{
    protected $signature = 'payments:cancel-unpaid';

    protected $description = 'Cancel online orders and bookings left unpaid for 30 minutes (answer 7)';

    public function handle(CancelUnpaidAction $action): int
    {
        $r = $action->run();
        $this->info("{$r['cancelled']} cancelled, {$r['paid']} found paid and recorded.");

        return self::SUCCESS;
    }
}
