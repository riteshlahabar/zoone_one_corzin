<?php

declare(strict_types=1);

namespace App\Lodging;

use App\Enums\LodgingBookingStatus;
use App\Enums\PaymentStatus;
use App\Models\LodgingBooking;
use App\Models\Payment;
use App\Support\IstDate;
use App\Support\Money;

/**
 * What a lodging booking costs and where its money stands, read from its
 * payment rows and never assumed from its status, so the customer and the
 * lodge are told the same thing. Needs the booking's payments and rooms loaded.
 */
final readonly class LodgingBill
{
    private function __construct(private LodgingBooking $booking, private ?Payment $payment) {}

    public static function of(LodgingBooking $booking): self
    {
        return new self($booking, $booking->payments
            ->filter(fn (Payment $p): bool => in_array($p->status, [PaymentStatus::Paid, PaymentStatus::Refunded], true))
            ->sortByDesc('id')->first());
    }

    /** What the customer pays: the rooms less the coupon. Also what is refunded. */
    public function total(): Money
    {
        return Money::fromPaise((int) $this->booking->total_paise);
    }

    /** Rooms × nights × price, before the coupon. */
    public function roomsTotal(): Money
    {
        return $this->total()->add($this->discount());
    }

    /** What the lodge's coupon took off; zero without one. */
    public function discount(): Money
    {
        return Money::fromPaise((int) $this->booking->discount_paise);
    }

    /** "2 rooms × 3 nights × ₹1,000.00" */
    public function breakdown(): string
    {
        return self::sum($this->booking->rooms->count(), $this->booking->nights, Money::fromPaise((int) $this->booking->price_per_night_paise));
    }

    /** The same line before there is a booking, for the review page. */
    public static function sum(int $rooms, int $nights, Money $pricePerNight): string
    {
        return $rooms.' '.str('room')->plural($rooms).' × '.$nights.' '.str('night')->plural($nights).' × '.$pricePerNight->format();
    }

    public function isPaid(): bool
    {
        return $this->payment?->status === PaymentStatus::Paid;
    }

    public function isRefunded(): bool
    {
        return $this->payment?->status === PaymentStatus::Refunded;
    }

    /** "Paid online", "Refunded in full", "Refund on its way" or "Not paid". */
    public function standing(): string
    {
        return match (true) {
            $this->isRefunded() => 'Refunded in full',
            $this->isPaid() && $this->isStopped() => 'Refund on its way',
            $this->isPaid() => 'Paid online',
            default => 'Not paid',
        };
    }

    /** To the customer, under the bill, once there is nothing left to pay. */
    public function forCustomer(): string
    {
        $amount = $this->total()->format();

        return match (true) {
            $this->isRefunded() => "Refunded {$amount} to your original payment method on ".IstDate::date($this->payment->refunded_at).'.',
            $this->isPaid() && $this->isStopped() => "Your refund of {$amount} is on its way to your original payment method.",
            $this->isPaid() => "Paid online {$amount}.",
            default => 'Not paid. Nothing was charged.',
        };
    }

    /** To the lodge before it rejects; null when nothing was paid. */
    public function beforeRejecting(): ?string
    {
        return $this->isPaid() ? $this->total()->format().' is refunded to the customer in full.' : null;
    }

    private function isStopped(): bool
    {
        return in_array($this->booking->current_status, [LodgingBookingStatus::Rejected, LodgingBookingStatus::Cancelled, LodgingBookingStatus::Expired], true);
    }
}
