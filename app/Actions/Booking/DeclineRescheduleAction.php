<?php

declare(strict_types=1);

namespace App\Actions\Booking;

use App\Actions\Booking\Concerns\RecordsBookingEvents;
use App\Enums\BookingActor;
use App\Enums\BookingEventKind;
use App\Exceptions\BookingBlockedException;
use App\Models\Booking;
use Illuminate\Support\Facades\DB;

/** The provider keeps the original time. The booking itself is untouched. */
final class DeclineRescheduleAction
{
    use RecordsBookingEvents;

    public function handle(Booking $booking, ?string $note = null): Booking
    {
        if (! $booking->hasPendingReschedule()) {
            throw new BookingBlockedException('There is no reschedule request to decline.');
        }

        DB::transaction(function () use ($booking, $note): void {
            $booking->forceFill([
                'reschedule_starts_at' => null,
                'reschedule_reason' => null,
                'reschedule_note' => null,
            ])->save();

            $this->record($booking, BookingEventKind::RescheduleDeclined, BookingActor::Provider, $note);
        });

        return $booking->refresh();
    }
}
