<?php

declare(strict_types=1);

namespace App\Actions\TableBooking;

use App\Models\TableBooking;
use App\Repositories\Contracts\TableBookingRepositoryContract;

/**
 * A paid request the restaurant never answered reads as expired once its
 * time comes (TableBooking::currentStatus), and nobody can move it after
 * that. Its payment goes back here, as on a rejection, so the money is never
 * stuck. Run by table-bookings:refund-expired; a refunded payment is not
 * found again, so a second run changes nothing.
 */
final class RefundExpiredTableBookingsAction
{
    public function __construct(
        private readonly TableBookingRepositoryContract $bookings,
        private readonly RefundTableBookingAction $refund,
    ) {}

    /** @return int how many expired bookings were refunded */
    public function run(): int
    {
        $expired = $this->bookings->expiredStillPaid();
        $expired->each(fn (TableBooking $booking) => $this->refund->handle($booking, 'Table booking expired: the restaurant did not answer in time.'));

        return $expired->count();
    }
}
