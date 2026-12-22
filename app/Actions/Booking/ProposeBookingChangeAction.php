<?php

declare(strict_types=1);

namespace App\Actions\Booking;

use App\Actions\Booking\Concerns\RecordsBookingEvents;
use App\Booking\BookingPaymentPosition;
use App\Booking\SlotCalendar;
use App\Booking\StoredTime;
use App\Enums\BookingActor;
use App\Enums\BookingEventKind;
use App\Enums\BookingStatus;
use App\Exceptions\BookingBlockedException;
use App\Models\Booking;
use App\StateMachine\BookingStateMachine;
use App\Support\IstDate;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * The provider answers a booking request with another time, a revised price,
 * or both — for a quotation service, the quoted price (decision #56). The
 * booking waits for the customer, who accepts or declines; the current slot
 * stays held meanwhile. A proposal can be revised until the customer answers.
 * A booking already paid for online can only get another time.
 */
final class ProposeBookingChangeAction
{
    use RecordsBookingEvents;

    public function __construct(
        private readonly BookingStateMachine $machine,
        private readonly SlotCalendar $calendar,
    ) {}

    public function handle(Booking $booking, ?CarbonImmutable $startsAt, ?Money $price, ?string $note): Booking
    {
        DB::transaction(function () use ($booking, $startsAt, $price, $note): void {
            // The same lock the customer's answer takes; the copy passed in may be old.
            DB::table('sellers')->where('id', $booking->seller_id)->lockForUpdate()->first();
            $this->propose($booking->refresh(), $startsAt, $price, $note);
        });

        return $booking->refresh();
    }

    private function propose(Booking $booking, ?CarbonImmutable $startsAt, ?Money $price, ?string $note): void
    {
        if (! in_array($booking->status, [BookingStatus::AwaitingProvider, BookingStatus::AwaitingCustomer], true)) {
            throw new BookingBlockedException('Only a booking that is not confirmed yet can get a proposal.');
        }

        $priceIsFixed = BookingPaymentPosition::of($booking)->priceIsFixed();
        $quotation = ! $priceIsFixed && (bool) $booking->service?->isQuotationOnly();

        if ($quotation && $price === null) {
            throw new BookingBlockedException('Enter the quoted price for this service.', 'proposed_price');
        }

        if ($price !== null && $price->toPaise() <= 0) {
            throw new BookingBlockedException('Enter a price of at least ₹1.', 'proposed_price');
        }

        if ($startsAt !== null) {
            $startsAt = StoredTime::of($startsAt);

            if ($startsAt->lessThanOrEqualTo(StoredTime::now())) {
                throw new BookingBlockedException('Propose a time in the future.', 'proposed_starts_at');
            }

            if ($startsAt->equalTo($booking->starts_at)) {
                $startsAt = null;
            } elseif (! $this->calendar->isFree((int) $booking->seller_id, $startsAt, (int) $booking->duration_max_minutes, (int) $booking->id)) {
                throw new BookingBlockedException($this->calendar->breakInTheWay((int) $booking->seller_id, $startsAt, (int) $booking->duration_max_minutes, (int) $booking->id)
                    ?? 'That time is not free in your calendar.', 'proposed_starts_at');
            }
        }

        if ($price !== null && ! $quotation && $price->toPaise() === (int) $booking->price_paise) {
            $price = null;
        }

        if ($priceIsFixed && $price !== null) {
            throw new BookingBlockedException(BookingPaymentPosition::PRICE_FIXED, 'proposed_price');
        }

        if ($startsAt === null && $price === null) {
            throw new BookingBlockedException($priceIsFixed ? 'Choose a new time.' : 'Change the time, the price or both.', 'proposed_starts_at');
        }

        $note = trim((string) $note);

        if ($booking->status === BookingStatus::AwaitingProvider) {
            $this->machine->assert($booking->status, BookingStatus::AwaitingCustomer, BookingActor::Provider);
        }

        $booking->forceFill([
            'status' => BookingStatus::AwaitingCustomer->value,
            'proposed_starts_at' => $startsAt,
            'proposed_price_paise' => $price?->toPaise(),
            'status_reason' => $note === '' ? null : mb_substr($note, 0, 500),
        ])->save();

        $summary = implode(', ', array_filter([
            $startsAt === null ? null : IstDate::dateTime($startsAt),
            $price?->format(),
        ]));
        $this->record($booking, BookingEventKind::ChangeProposed, BookingActor::Provider, $summary);
    }
}
