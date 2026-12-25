<?php

declare(strict_types=1);

namespace App\Actions\Lodging;

use App\Models\LodgingBooking;
use App\Repositories\Contracts\LodgingBookingRepositoryContract;

/**
 * A paid request the lodge never answered reads as expired once its check-in
 * date is over (LodgingBooking::currentStatus), and nobody can move it after
 * that. Its payment goes back here, as on a rejection. Run by
 * lodging-bookings:settle; a refunded payment is not found again, so a second
 * run changes nothing.
 */
final class RefundExpiredLodgingBookingsAction
{
    public function __construct(
        private readonly LodgingBookingRepositoryContract $bookings,
        private readonly RefundLodgingBookingAction $refund,
    ) {}

    /** @return int how many expired bookings were refunded */
    public function run(): int
    {
        $expired = $this->bookings->expiredStillPaid();
        $expired->each(fn (LodgingBooking $booking) => $this->refund->handle($booking, 'Lodging booking expired: the lodge did not answer in time.'));

        return $expired->count();
    }
}
