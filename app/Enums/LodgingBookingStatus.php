<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Where a lodging booking stands. Who may move it where is
 * App\StateMachine\LodgingBookingStateMachine's to say.
 *
 * PendingPayment: not paid yet. The room is held; the booking reaches the
 * lodge once paid, or is cancelled after CancelUnpaidAction::MINUTES.
 *
 * Expired is never stored: a paid request the lodge did not answer by the
 * end of its check-in date reads as expired (LodgingBooking::currentStatus).
 */
enum LodgingBookingStatus: string
{
    use HasOptions;

    case PendingPayment = 'pending_payment';
    case Requested = 'requested';
    case Confirmed = 'confirmed';
    case Rejected = 'rejected';
    case Cancelled = 'cancelled';
    case Expired = 'expired';

    /** What the customer reads. */
    public function label(): string
    {
        return match ($this) {
            self::PendingPayment => 'Awaiting payment',
            self::Requested => 'Waiting for the lodge to accept',
            self::Confirmed => 'Confirmed',
            self::Rejected => 'Not accepted',
            self::Cancelled => 'Cancelled',
            self::Expired => 'Expired',
        };
    }

    /** What the lodge reads: a request is new to it. */
    public function sellerLabel(): string
    {
        return $this === self::Requested ? 'New request' : $this->label();
    }

    /** One line for the customer under the status, for a booking of one room. */
    public function hint(): string
    {
        return $this->hintFor(1);
    }

    /** hint() for a booking of this many rooms. */
    public function hintFor(int $rooms): string
    {
        $are = $rooms === 1 ? 'room is' : 'rooms are';

        return match ($this) {
            self::PendingPayment => "Pay within 30 minutes to send this booking to the lodge. Unpaid, it is cancelled and the {$are} freed.",
            self::Requested => "Your {$are} held for you. The lodge still has to accept your booking.",
            self::Confirmed => "Your {$are} booked.",
            self::Rejected => 'The lodge could not take this booking.',
            self::Cancelled => 'This booking was cancelled.',
            self::Expired => 'The lodge did not answer by the end of the check-in date. Please book again or call the lodge.',
        };
    }

    /** Storefront chip tone: a class suffix in the page CSS. */
    public function tone(): string
    {
        return match ($this) {
            self::PendingPayment, self::Requested => 'amber',
            self::Confirmed => 'purple',
            self::Rejected, self::Cancelled, self::Expired => 'red',
        };
    }

    /** Cuba badge class. */
    public function colour(): string
    {
        return match ($this) {
            self::PendingPayment, self::Requested => 'warning',
            self::Confirmed => 'primary',
            self::Rejected, self::Cancelled => 'danger',
            self::Expired => 'secondary',
        };
    }
}
