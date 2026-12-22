<?php

declare(strict_types=1);

namespace App\WhatsApp\Hooks;

use App\Models\TableBooking;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Queues the WhatsApp messages for each table booking change. Table bookings
 * keep no history rows, so this watches the booking row itself, which every
 * table booking Action saves inside its own transaction.
 *
 * A failure here is logged (ids only, no personal data) and swallowed: a
 * message must never stop a booking from moving.
 */
final class TableBookingObserver
{
    public function __construct(private readonly TableBookingMessages $messages) {}

    public function created(TableBooking $booking): void
    {
        $this->queue($booking, true);
    }

    public function updated(TableBooking $booking): void
    {
        $this->queue($booking, false);
    }

    private function queue(TableBooking $booking, bool $placed): void
    {
        try {
            $this->messages->forChange($booking, $placed);
        } catch (Throwable $e) {
            Log::warning('WhatsApp message for a table booking could not be queued.', [
                'table_booking_id' => $booking->id,
                'error' => $e::class,
            ]);
        }
    }
}
