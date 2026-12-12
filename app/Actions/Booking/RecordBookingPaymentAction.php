<?php

declare(strict_types=1);

namespace App\Actions\Booking;

use App\Actions\Booking\Concerns\ChangesBookingStatus;
use App\Enums\BookingActor;
use App\Enums\BookingEventKind;
use App\Enums\BookingStatus;
use App\Models\Booking;

/** Requirement 7.1: the online payment for a booking was captured; it goes to the provider. */
final class RecordBookingPaymentAction
{
    use ChangesBookingStatus;

    public function handle(Booking $booking): Booking
    {
        return $this->move($booking, BookingStatus::AwaitingProvider, BookingActor::System, BookingEventKind::Paid);
    }
}
