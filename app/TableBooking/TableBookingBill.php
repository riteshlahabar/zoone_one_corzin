<?php

declare(strict_types=1);

namespace App\TableBooking;

use App\Enums\PaymentStatus;
use App\Enums\TableBookingStatus;
use App\Models\Payment;
use App\Models\TableBooking;
use App\Models\TableBookingDish;
use App\Support\IstDate;
use App\Support\Money;

/**
 * What a table booking costs and where its money stands, read from its
 * payment rows and never assumed from its status, so the customer and the
 * restaurant are told the same thing. Needs the booking's payments (and
 * dishes for the dish line) loaded.
 */
final readonly class TableBookingBill
{
    private function __construct(private TableBooking $booking, private ?Payment $payment) {}

    public static function of(TableBooking $booking): self
    {
        return new self($booking, $booking->payments
            ->filter(fn (Payment $p): bool => in_array($p->status, [PaymentStatus::Paid, PaymentStatus::Refunded], true))
            ->sortByDesc('id')->first());
    }

    public function total(): Money
    {
        return Money::fromPaise((int) $this->booking->total_paise);
    }

    public function isPaid(): bool
    {
        return $this->payment?->status === PaymentStatus::Paid;
    }

    /** "Table only – ₹100.00 charge paid", "Table + food – ₹500.00 food refunded", "Table only – free". */
    public function summary(): string
    {
        if ($this->total()->isZero()) {
            return 'Table only – free';
        }

        $what = $this->booking->with_food
            ? 'Table + food – '.$this->total()->format().' food'
            : 'Table only – '.$this->total()->format().' charge';

        return $what.' '.match ($this->payment?->status) {
            PaymentStatus::Paid => 'paid',
            PaymentStatus::Refunded => 'refunded',
            default => 'not paid',
        };
    }

    /** "Paneer Tikka · Half × 2, Butter Naan × 3": the restaurant's list. */
    public function dishesLine(): string
    {
        return $this->booking->dishes->map(fn (TableBookingDish $d): string => $d->name.' × '.$d->quantity)->implode(', ');
    }

    /** The summary, with the dishes when food was ordered. */
    public function listLine(): string
    {
        return $this->booking->with_food ? $this->summary().': '.$this->dishesLine() : $this->summary();
    }

    /** To the customer, under the bill, once there is nothing left to pay. */
    public function forCustomer(): string
    {
        $amount = $this->total()->format();

        return match (true) {
            $this->payment?->status === PaymentStatus::Refunded => "Refunded {$amount} to your original payment method on ".IstDate::date($this->payment->refunded_at).'.',
            $this->isPaid() && $this->isStopped() => "Your refund of {$amount} is on its way to your original payment method.",
            $this->isPaid() => "Paid online {$amount}.",
            default => 'Not paid. Nothing was charged.',
        };
    }

    /** To the restaurant before it rejects or cancels; null when nothing was paid. */
    public function beforeStopping(): ?string
    {
        return $this->isPaid() ? 'The customer paid '.$this->total()->format().' online. It is refunded in full.' : null;
    }

    private function isStopped(): bool
    {
        return in_array($this->booking->current_status, [TableBookingStatus::Rejected, TableBookingStatus::Cancelled, TableBookingStatus::Expired], true);
    }
}
