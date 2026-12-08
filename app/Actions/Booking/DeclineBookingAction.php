<?php

declare(strict_types=1);

namespace App\Actions\Booking;

use App\Actions\Booking\Concerns\ChangesBookingStatus;
use App\Enums\BookingActor;
use App\Enums\BookingEventKind;
use App\Enums\BookingStatus;
use App\Models\Booking;

/** The provider refuses a request. A reason is required: the customer reads it. */
final class DeclineBookingAction
{
    use ChangesBookingStatus;

    public function handle(Booking $booking, ?string $reason): Booking
    {
        $reason = $this->requireReason($reason, 'Tell the customer why you cannot take this booking.');

        return $this->move($booking, BookingStatus::Declined, BookingActor::Provider, BookingEventKind::Declined, $reason);
    }
}
