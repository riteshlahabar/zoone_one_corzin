<?php

declare(strict_types=1);

namespace App\Actions\Lodging;

use App\Actions\Wallet\RecordLodgingEarningAction;
use App\Models\LodgingBooking;
use App\Repositories\Contracts\LodgingBookingRepositoryContract;

/**
 * Lodging has no "completed" step, so an accepted stay earns the lodge its
 * share once the check-out date and time pass. Run by lodging-bookings:settle;
 * a stay on the wallet is not found again.
 */
final class CreditFinishedStaysAction
{
    public function __construct(
        private readonly LodgingBookingRepositoryContract $bookings,
        private readonly RecordLodgingEarningAction $earning,
    ) {}

    /** @return int how many stays were credited */
    public function run(): int
    {
        return $this->bookings->finishedNotEarned()
            ->filter(fn (LodgingBooking $booking): bool => $this->earning->handle($booking) !== null)
            ->count();
    }
}
