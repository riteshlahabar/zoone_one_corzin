<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Where a service booking stands. Transitions live in
 * App\StateMachine\BookingTransitionTable, never here, so the one table is
 * the only place that says who may move a booking where.
 *
 * The design shows four customer-facing stages (placed, provider confirms,
 * scheduled, completed); stage() maps the six statuses onto them.
 */
enum BookingStatus: string
{
    use HasOptions;

    /** Placed by the customer; the provider has not answered yet. */
    /** Requirement 7.1: paid online; waits here until the payment is captured. */
    case PendingPayment = 'pending_payment';

    case AwaitingProvider = 'awaiting_provider';

    /** The provider proposed another time or price (or sent a quotation); the customer decides. */
    case AwaitingCustomer = 'awaiting_customer';

    /** The provider accepted the slot. */
    case Confirmed = 'confirmed';

    /** The provider has started the job. */
    case InProgress = 'in_progress';

    case Completed = 'completed';

    /** The provider refused the request. */
    case Declined = 'declined';

    /** The customer withdrew it. */
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::PendingPayment => 'Awaiting payment',
            self::AwaitingProvider => 'Awaiting confirmation',
            self::AwaitingCustomer => 'Awaiting customer reply',
            self::Confirmed => 'Confirmed',
            self::InProgress => 'In progress',
            self::Completed => 'Completed',
            self::Declined => 'Declined by provider',
            self::Cancelled => 'Cancelled',
        };
    }

    /** One-line explanation under the status chip. */
    public function hint(): string
    {
        return match ($this) {
            self::PendingPayment => 'Complete the payment within 30 minutes to send this booking to the provider.',
            self::AwaitingProvider => 'Your booking request has been received. Provider confirmation is pending.',
            self::AwaitingCustomer => 'The provider proposed a change. Accept or decline it.',
            self::Confirmed => 'Your provider has confirmed this appointment.',
            self::InProgress => 'Your provider has started the service.',
            self::Completed => 'Service completed. Share your experience with the provider.',
            self::Declined => 'The provider could not take this booking.',
            self::Cancelled => 'This booking was cancelled.',
        };
    }

    /** Storefront chip tone — a class suffix in the page CSS. */
    public function tone(): string
    {
        return match ($this) {
            self::PendingPayment, self::AwaitingProvider, self::AwaitingCustomer => 'amber',
            self::Confirmed, self::InProgress => 'purple',
            self::Completed => 'green',
            self::Declined, self::Cancelled => 'red',
        };
    }

    /** Cuba badge class for the seller panel. */
    public function colour(): string
    {
        return match ($this) {
            self::PendingPayment, self::AwaitingProvider, self::AwaitingCustomer => 'warning',
            self::Confirmed => 'primary',
            self::InProgress => 'info',
            self::Completed => 'success',
            self::Declined, self::Cancelled => 'danger',
        };
    }

    /** The design's four-step progress: how many steps are done. 0 = stopped. */
    public function stage(): int
    {
        return match ($this) {
            self::PendingPayment => 0,
            self::AwaitingProvider, self::AwaitingCustomer => 1,
            self::Confirmed => 2,
            self::InProgress => 3,
            self::Completed => 4,
            self::Declined, self::Cancelled => 0,
        };
    }

    /** Point 79. Null before payment: such a booking was never sent to the provider. */
    public function commissionStage(): ?CommissionStage
    {
        return match ($this) {
            self::PendingPayment => null,
            self::AwaitingProvider, self::AwaitingCustomer, self::Confirmed, self::InProgress => CommissionStage::Estimated,
            self::Completed => CommissionStage::Earned,
            self::Declined, self::Cancelled => CommissionStage::NotEarned,
        };
    }

    public function isTerminal(): bool
    {
        return in_array($this, [self::Completed, self::Declined, self::Cancelled], true);
    }

    /** Still holding a slot on the provider's calendar. */
    public function holdsSlot(): bool
    {
        return in_array($this, [self::PendingPayment, self::AwaitingProvider, self::AwaitingCustomer, self::Confirmed, self::InProgress], true);
    }

    /** @return list<self> the "Upcoming" tab */
    public static function upcoming(): array
    {
        // Pending payment holds the slot for the 30 minutes it may be paid in.
        return [self::PendingPayment, self::AwaitingProvider, self::AwaitingCustomer, self::Confirmed, self::InProgress];
    }

    /** @return list<self> the "Cancelled" tab — either side stopped it */
    public static function stopped(): array
    {
        return [self::Declined, self::Cancelled];
    }
}
