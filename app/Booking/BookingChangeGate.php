<?php

declare(strict_types=1);

namespace App\Booking;

use App\Models\Booking;
use App\Repositories\Contracts\BookingRepositoryContract;
use App\Repositories\Contracts\SellerBookingRuleRepositoryContract;
use App\StateMachine\BookingStateMachine;
use Carbon\CarbonImmutable;

/**
 * May the customer cancel or reschedule this booking now? Status first
 * (BookingStateMachine), then the provider's BookingRules. The Actions call
 * this before writing, the screens call it to show or hide the buttons — so
 * the rule lives in one place and the UI can never be the only guard.
 *
 * Cutoffs compare instants (starts_at minus N hours against now), so the
 * zone a Carbon happens to carry cannot shift the boundary. A booking is
 * closed from exactly N hours before its start onwards.
 *
 * Reschedule count = approved requests (booking_events) + the pending one.
 * A new request replaces the pending one, so a request is allowed while the
 * approved count is below the limit.
 */
final class BookingChangeGate
{
    public const CANCEL_CLOSED = 'Cancellation closed — contact the provider';

    public const RESCHEDULE_CLOSED = 'Rescheduling closed — contact the provider';

    public const RESCHEDULE_LIMIT = 'Reschedule limit reached';

    public function __construct(
        private readonly BookingStateMachine $machine,
        private readonly SellerBookingRuleRepositoryContract $rules,
        private readonly BookingRepositoryContract $bookings,
    ) {}

    public function rulesFor(Booking $booking): BookingRules
    {
        return $this->rules->forSeller((int) $booking->seller_id);
    }

    public function cancel(Booking $booking, ?CarbonImmutable $now = null): ChangeVerdict
    {
        if (! $this->machine->customerCanCancel($booking->status)) {
            return ChangeVerdict::byStatus();
        }

        $cutoff = $this->rulesFor($booking)->cancelCutoffHours;

        return $this->pastCutoff($booking, $cutoff, $now)
            ? ChangeVerdict::closed(self::CANCEL_CLOSED)
            : ChangeVerdict::allow();
    }

    public function reschedule(Booking $booking, ?CarbonImmutable $now = null): ChangeVerdict
    {
        if (! $this->machine->customerCanReschedule($booking->status)) {
            return ChangeVerdict::byStatus();
        }

        $rules = $this->rulesFor($booking);

        if ($this->approvedReschedules($booking) >= $rules->maxReschedules) {
            return ChangeVerdict::closed(self::RESCHEDULE_LIMIT);
        }

        return $this->pastCutoff($booking, $rules->rescheduleCutoffHours, $now)
            ? ChangeVerdict::closed(self::RESCHEDULE_CLOSED)
            : ChangeVerdict::allow();
    }

    /** Approved + pending: what the customer has used of the limit. */
    public function reschedulesUsed(Booking $booking): int
    {
        return $this->approvedReschedules($booking) + ($booking->hasPendingReschedule() ? 1 : 0);
    }

    /** @return array{canCancel: bool, canReschedule: bool, cancelNotice: ?string, rescheduleNotice: ?string, rules: BookingRules} */
    public function forScreen(Booking $booking): array
    {
        $cancel = $this->cancel($booking);
        $reschedule = $this->reschedule($booking);

        return [
            'canCancel' => $cancel->allowed,
            'canReschedule' => $reschedule->allowed,
            'cancelNotice' => $cancel->notice,
            'rescheduleNotice' => $reschedule->notice,
            'rules' => $this->rulesFor($booking),
        ];
    }

    private function approvedReschedules(Booking $booking): int
    {
        return $this->bookings->approvedRescheduleCount((int) $booking->id);
    }

    private function pastCutoff(Booking $booking, int $hours, ?CarbonImmutable $now): bool
    {
        if ($hours === 0) {
            return false;
        }

        $closesAt = CarbonImmutable::instance($booking->starts_at)->subHours($hours);

        return ! ($now ?? CarbonImmutable::now())->lessThan($closesAt);
    }
}
