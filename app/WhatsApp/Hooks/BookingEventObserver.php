<?php

declare(strict_types=1);

namespace App\WhatsApp\Hooks;

use App\Models\BookingEvent;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Queues the WhatsApp messages for each booking event. A failure here is
 * logged (ids only, no personal data) and swallowed: a message must never
 * stop a booking from moving.
 */
final class BookingEventObserver
{
    public function __construct(private readonly BookingMessages $messages) {}

    public function created(BookingEvent $event): void
    {
        try {
            $this->messages->forEvent($event);
        } catch (Throwable $e) {
            Log::warning('WhatsApp message for a booking could not be queued.', [
                'booking_event_id' => $event->id,
                'error' => $e::class,
            ]);
        }
    }
}
