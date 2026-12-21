<?php

declare(strict_types=1);

namespace App\Actions\Booking;

use App\Actions\Booking\Concerns\RecordsBookingEvents;
use App\Booking\BookingChangeGate;
use App\Booking\SlotCalendar;
use App\Booking\StoredTime;
use App\Enums\BookingActor;
use App\Enums\BookingEventKind;
use App\Exceptions\BookingBlockedException;
use App\Models\Booking;
use App\Support\IstDate;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * The customer asks for a new time. The booking keeps its current slot until
 * the provider approves, so a declined request leaves nothing broken. One
 * request at a time: a new one replaces the pending one. The provider's
 * reschedule cutoff and limit are BookingChangeGate's to enforce.
 */
final class RequestRescheduleAction
{
    use RecordsBookingEvents;

    public function __construct(
        private readonly BookingChangeGate $gate,
        private readonly SlotCalendar $calendar,
    ) {}

    public function handle(Booking $booking, CarbonImmutable $startsAt, ?string $reason, ?string $note = null): Booking
    {
        $verdict = $this->gate->reschedule($booking);

        if (! $verdict->allowed) {
            throw new BookingBlockedException($verdict->notice ?? 'This booking can no longer be rescheduled.');
        }

        $reason = trim((string) $reason);

        if ($reason === '') {
            throw new BookingBlockedException('Choose a reason for rescheduling.', 'reason');
        }

        $startsAt = StoredTime::of($startsAt);

        if ($startsAt->equalTo($booking->starts_at)) {
            throw new BookingBlockedException('Pick a time different from the current one.');
        }

        if (! $this->calendar->isFree((int) $booking->seller_id, $startsAt, (int) $booking->duration_max_minutes, (int) $booking->id)) {
            throw new BookingBlockedException($this->calendar->breakInTheWay((int) $booking->seller_id, $startsAt, (int) $booking->duration_max_minutes, (int) $booking->id)
                ?? 'That time is not available. Please pick another slot.');
        }

        $note = trim((string) $note);

        DB::transaction(function () use ($booking, $startsAt, $reason, $note): void {
            $booking->forceFill([
                'reschedule_starts_at' => $startsAt,
                'reschedule_reason' => $reason,
                'reschedule_note' => $note === '' ? null : mb_substr($note, 0, 500),
            ])->save();

            $label = IstDate::dateTime($startsAt);
            $this->record($booking, BookingEventKind::RescheduleRequested, BookingActor::Customer, "{$label} — {$reason}");
        });

        return $booking->refresh();
    }
}
