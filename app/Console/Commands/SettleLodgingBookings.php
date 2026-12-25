<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Actions\Lodging\CreditFinishedStaysAction;
use App\Actions\Lodging\RefundExpiredLodgingBookingsAction;
use Illuminate\Console\Command;

/**
 * Refunds paid lodging bookings the lodge never answered, and credits the
 * stays that are over. Scheduled every five minutes in routes/console.php;
 * both steps are idempotent.
 */
final class SettleLodgingBookings extends Command
{
    protected $signature = 'lodging-bookings:settle';

    protected $description = 'Refund unanswered lodging bookings after their check-in date and credit finished stays';

    public function handle(RefundExpiredLodgingBookingsAction $refund, CreditFinishedStaysAction $credit): int
    {
        $this->info($refund->run().' expired lodging booking(s) refunded.');
        $this->info($credit->run().' finished stay(s) credited.');

        return self::SUCCESS;
    }
}
