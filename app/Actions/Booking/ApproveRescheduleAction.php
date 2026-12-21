<?php

declare(strict_types=1);

namespace App\Actions\Booking;

use App\Actions\Booking\Concerns\RecordsBookingEvents;
use App\Booking\SlotCalendar;
use App\Booking\StoredTime;
use App\Enums\BookingActor;
use App\Enums\BookingEventKind;
use App\Exceptions\BookingBlockedException;
use App\Models\Booking;
use Illuminate\Support\Facades\DB;

/**
 * The provider accepts the customer's new time. The slot is checked again,
 * under the provider's lock, because it may have filled since the request.
 */
final class ApproveRescheduleAction
{
    use RecordsBookingEvents;

    public function __construct(private readonly SlotCalendar $calendar) {}

    public function handle(Booking $booking): Booking
    {
        DB::transaction(function () use ($booking): void {
            DB::table('sellers')->where('id', $booking->seller_id)->lockForUpdate()->first();

            // Read again under the lock: it may have been cancelled or asked anew since.
            if (! $booking->refresh()->hasPendingReschedule() || ! $booking->status->holdsSlot()) {
                throw new BookingBlockedException('There is no reschedule request to approve.');
            }

            $startsAt = StoredTime::of($booking->reschedule_starts_at);
            $max = (int) $booking->duration_max_minutes;

            if (! $this->calendar->isFree((int) $booking->seller_id, $startsAt, $max, (int) $booking->id)) {
                $break = $this->calendar->breakInTheWay((int) $booking->seller_id, $startsAt, $max, (int) $booking->id);

                throw new BookingBlockedException(($break ?? 'That time has filled up since the request.').' Decline it so the customer can pick again.');
            }

            $booking->forceFill([
                'starts_at' => $startsAt,
                'ends_at' => $startsAt->addMinutes($max),
                'reschedule_starts_at' => null,
                'reschedule_reason' => null,
                'reschedule_note' => null,
            ])->save();

            $this->record($booking, BookingEventKind::RescheduleApproved, BookingActor::Provider);
        });

        return $booking->refresh();
    }
}
