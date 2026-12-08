<?php

declare(strict_types=1);

namespace App\Actions\Booking;

use App\Actions\Booking\Concerns\ChangesBookingStatus;
use App\Enums\BookingActor;
use App\Enums\BookingEventKind;
use App\Enums\BookingStatus;
use App\Models\Booking;

final class CompleteBookingAction
{
    use ChangesBookingStatus;

    public function handle(Booking $booking): Booking
    {
        return $this->move($booking, BookingStatus::Completed, BookingActor::Provider, BookingEventKind::Completed);
    }
}
