<?php

declare(strict_types=1);

namespace App\Actions\Lodging;

use App\Actions\Lodging\Concerns\MovesLodgingBookings;
use App\Enums\BookingActor;
use App\Enums\LodgingBookingStatus;
use App\Exceptions\LodgingRefusedException;
use App\Lodging\LodgingCancelWindow;
use App\Models\LodgingBooking;

/**
 * The customer cancels, inside the lodge's window (LodgingCancelWindow). Frees
 * the rooms and refunds in full.
 */
final class CancelLodgingBookingAction
{
    use MovesLodgingBookings;

    /** @throws LodgingRefusedException on `booking` (not this customer's) or `cancel` (too late, with the limit, or over) */
    public function handle(int $customerId, int $bookingId): LodgingBooking
    {
        return $this->move($bookingId, ['customer_id' => $customerId], LodgingBookingStatus::Cancelled, BookingActor::Customer, check: function (LodgingBooking $row): void {
            $refusal = app(LodgingCancelWindow::class)->refusal($row);

            if ($refusal !== null) {
                throw new LodgingRefusedException($refusal, 'cancel');
            }
        });
    }
}
