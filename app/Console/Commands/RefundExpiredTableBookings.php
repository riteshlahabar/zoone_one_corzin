<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Actions\TableBooking\RefundExpiredTableBookingsAction;
use Illuminate\Console\Command;

/**
 * Refunds paid table bookings the restaurant never answered before their
 * time. Scheduled every five minutes in routes/console.php; idempotent.
 */
final class RefundExpiredTableBookings extends Command
{
    protected $signature = 'table-bookings:refund-expired';

    protected $description = 'Refund paid table bookings the restaurant did not answer before their time';

    public function handle(RefundExpiredTableBookingsAction $refund): int
    {
        $this->info($refund->run().' expired table booking(s) refunded.');

        return self::SUCCESS;
    }
}
