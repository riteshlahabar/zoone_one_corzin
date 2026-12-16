<?php

declare(strict_types=1);

namespace App\Booking;

use App\Enums\BookingPaymentState;
use App\Enums\BookingStatus;
use App\Enums\PaymentStatus;
use App\Models\Booking;
use App\Repositories\Contracts\PaymentRepositoryContract;

/**
 * What a booking's screens say about its money, read from the payment row and
 * never assumed from the booking's status. Every message about a cancellation
 * comes from here, so the customer, the provider and the admin are told the
 * same thing.
 *
 * A refund is asked for as the booking is cancelled, and the payment becomes
 * Refunded only when the gateway accepts it. Paid on a stopped booking is
 * therefore a refund still owed; whether it is slow or was refused is in the
 * error log, not on the row.
 */
final readonly class BookingPaymentPosition
{
    public const PRICE_FIXED = 'The customer has already paid online, so the price cannot be changed. You can propose a new time.';

    private function __construct(
        public BookingPaymentState $state,
        private BookingStatus $status,
        private string $amount,
    ) {}

    public static function of(Booking $booking): self
    {
        if ($booking->payment_method !== Booking::PAY_ONLINE) {
            return new self(BookingPaymentState::AfterService, $booking->status, $booking->total()->format());
        }

        $payment = app(PaymentRepositoryContract::class)->decisiveForBooking((int) $booking->id);

        return new self(match ($payment?->status) {
            PaymentStatus::Paid => BookingPaymentState::Paid,
            PaymentStatus::Refunded => BookingPaymentState::Refunded,
            default => BookingPaymentState::Unpaid,
        }, $booking->status, ($payment?->amount() ?? $booking->total())->format());
    }

    /** The short payment status beside the payment method. */
    public function label(): string
    {
        return match ($this->state) {
            BookingPaymentState::AfterService => $this->status === BookingStatus::Completed ? 'Pay the provider' : 'Nothing charged',
            BookingPaymentState::Unpaid => $this->isStopped() ? 'Not paid' : 'Awaiting payment',
            BookingPaymentState::Paid => $this->isStopped() ? 'Refund pending' : 'Paid',
            BookingPaymentState::Refunded => 'Refunded',
        };
    }

    /** Cancelled or declined, with the customer's money still held. */
    public function refundIsOwed(): bool
    {
        return $this->state === BookingPaymentState::Paid && $this->isStopped();
    }

    /**
     * Owner's decision, 16-12-2026: while the customer's online payment is
     * held the price stays, because a new one would collect or refund nothing.
     */
    public function priceIsFixed(): bool
    {
        return $this->state === BookingPaymentState::Paid;
    }

    /** To the customer, where the provider had proposed another price. */
    public function priceKept(): string
    {
        return "The price stays the same: you have already paid {$this->amount} online.";
    }

    /** The provider still has the total to collect. */
    public function isDueAfterService(): bool
    {
        return $this->state === BookingPaymentState::AfterService && ! $this->isStopped();
    }

    public function isStopped(): bool
    {
        return in_array($this->status, BookingStatus::stopped(), true);
    }

    /** To the customer, before they cancel. */
    public function beforeCancelling(): string
    {
        return match ($this->state) {
            BookingPaymentState::AfterService => 'You have not been charged: this booking is paid after the service.',
            BookingPaymentState::Unpaid => 'You have not paid for this booking yet, so there is nothing to refund.',
            BookingPaymentState::Paid => "You paid {$this->amount} online. Cancelling refunds the full amount to your original payment method.",
            BookingPaymentState::Refunded => $this->afterCancelling(),
        };
    }

    /** To the customer, once the booking is cancelled or declined. */
    public function afterCancelling(): string
    {
        return match ($this->state) {
            BookingPaymentState::AfterService => 'Nothing was charged: this booking was to be paid after the service.',
            BookingPaymentState::Unpaid => 'No online payment was received for this booking.',
            BookingPaymentState::Paid => "Your online payment of {$this->amount} has not been refunded yet. Please contact us through the Help Centre with your booking reference.",
            BookingPaymentState::Refunded => "Your online payment of {$this->amount} has been refunded to your original payment method.",
        };
    }

    /** To the provider, under "Next step": where this booking's money stands. */
    public function forProvider(): string
    {
        return match (true) {
            $this->isStopped() => $this->afterCancellingForStaff(),
            $this->state === BookingPaymentState::Refunded => "The customer's online payment of {$this->amount} was refunded.",
            $this->status === BookingStatus::PendingPayment => "Waiting for the customer's online payment.",
            $this->status === BookingStatus::Completed => $this->state === BookingPaymentState::Paid
                ? 'The customer paid online; your share was added to your wallet when you completed the job.'
                : 'The customer pays you directly; the ZooneOne commission was taken from your wallet when you completed the job.',
            $this->state === BookingPaymentState::Paid => 'The customer has paid online; your share reaches your wallet when you complete the job.',
            $this->state === BookingPaymentState::Unpaid => 'No online payment has been received yet.',
            default => 'The customer pays you after the service.',
        };
    }

    /** To the provider or the admin, before they cancel. */
    public function beforeCancellingForStaff(): string
    {
        return match ($this->state) {
            BookingPaymentState::AfterService => 'Nothing to refund: the customer pays after the service.',
            BookingPaymentState::Unpaid => 'Nothing to refund: no online payment has been received.',
            BookingPaymentState::Paid => "The customer paid {$this->amount} online. Cancelling refunds it in full.",
            BookingPaymentState::Refunded => $this->afterCancellingForStaff(),
        };
    }

    /** To the provider or the admin, once the booking is cancelled or declined. */
    public function afterCancellingForStaff(): string
    {
        return match ($this->state) {
            BookingPaymentState::AfterService => 'Nothing was collected: the customer was to pay after the service.',
            BookingPaymentState::Unpaid => 'No online payment was received.',
            BookingPaymentState::Paid => "The customer's online payment of {$this->amount} has not been refunded yet.",
            BookingPaymentState::Refunded => "The customer's online payment of {$this->amount} was refunded.",
        };
    }
}
