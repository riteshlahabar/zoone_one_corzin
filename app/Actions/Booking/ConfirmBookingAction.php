<?php

declare(strict_types=1);

namespace App\Actions\Booking;

use App\Actions\Booking\Concerns\ChangesBookingStatus;
use App\Enums\BookingActor;
use App\Enums\BookingEventKind;
use App\Enums\BookingStatus;
use App\Exceptions\BookingBlockedException;
use App\Models\Booking;

final class ConfirmBookingAction
{
    use ChangesBookingStatus;

    public function handle(Booking $booking): Booking
    {
        // A quotation service is confirmed by the customer accepting the quote.
        if ($booking->service?->isQuotationOnly() && (int) $booking->price_paise === 0) {
            throw new BookingBlockedException('Send the customer a quotation first.');
        }

        return $this->move($booking, BookingStatus::Confirmed, BookingActor::Provider, BookingEventKind::Confirmed);
    }
}
