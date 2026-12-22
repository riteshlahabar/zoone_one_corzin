<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Where a table booking stands. Who may move it where is
 * App\StateMachine\TableBookingStateMachine's to say.
 *
 * PendingPayment: a booking with a charge or food, not paid yet. The table is held; it reaches
 * the restaurant once paid, or is cancelled after CancelUnpaidAction::MINUTES.
 *
 * Expired is never stored: a request whose time came without an answer reads
 * as expired (TableBooking::currentStatus), so no job has to run for it.
 */
enum TableBookingStatus: string
{
    use HasOptions;

    case PendingPayment = 'pending_payment';
    case Requested = 'requested';
    case Confirmed = 'confirmed';
    case Arrived = 'arrived';
    case Completed = 'completed';
    case NoShow = 'no_show';
    case Rejected = 'rejected';
    case Cancelled = 'cancelled';
    case Expired = 'expired';

    public function label(): string
    {
        return match ($this) {
            self::PendingPayment => 'Awaiting payment',
            self::Requested => 'Waiting for the restaurant to accept',
            self::Confirmed => 'Confirmed',
            self::Arrived => 'Arrived',
            self::Completed => 'Completed',
            self::NoShow => 'No-show',
            self::Rejected => 'Not accepted',
            self::Cancelled => 'Cancelled',
            self::Expired => 'Expired',
        };
    }

    /** One line for the customer under the status. */
    public function hint(): string
    {
        return match ($this) {
            self::PendingPayment => 'Pay within 30 minutes to send this booking to the restaurant. Unpaid, it is cancelled and the table is freed.',
            self::Requested => 'The table is held for you. The restaurant still has to accept your request.',
            self::Confirmed => 'Your table is booked. Please arrive on time.',
            self::Arrived => 'Enjoy your meal.',
            self::Completed => 'Thank you for visiting.',
            self::NoShow => 'The restaurant marked this booking as not visited.',
            self::Rejected => 'The restaurant could not take this booking.',
            self::Cancelled => 'This booking was cancelled.',
            self::Expired => 'The restaurant did not answer before the booked time. Please book again or call the restaurant.',
        };
    }

    /** Storefront chip tone: a class suffix in the page CSS. */
    public function tone(): string
    {
        return match ($this) {
            self::PendingPayment, self::Requested => 'amber',
            self::Confirmed, self::Arrived => 'purple',
            self::Completed => 'green',
            self::NoShow, self::Rejected, self::Cancelled, self::Expired => 'red',
        };
    }

    /** Cuba badge class. */
    public function colour(): string
    {
        return match ($this) {
            self::PendingPayment, self::Requested => 'warning',
            self::Confirmed => 'primary',
            self::Arrived => 'info',
            self::Completed => 'success',
            self::NoShow, self::Rejected, self::Cancelled => 'danger',
            self::Expired => 'secondary',
        };
    }
}
