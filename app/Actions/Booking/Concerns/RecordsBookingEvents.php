<?php

declare(strict_types=1);

namespace App\Actions\Booking\Concerns;

use App\Enums\BookingActor;
use App\Enums\BookingEventKind;
use App\Models\Booking;
use App\Models\BookingEvent;

/** Appends one line to the booking's activity list. Never edits one. */
trait RecordsBookingEvents
{
    private function record(Booking $booking, BookingEventKind $kind, BookingActor $actor, ?string $note = null): void
    {
        BookingEvent::query()->create([
            'booking_id' => $booking->id,
            'kind' => $kind->value,
            'actor' => $actor->value,
            'note' => $note === null || trim($note) === '' ? null : trim($note),
        ]);
    }
}
