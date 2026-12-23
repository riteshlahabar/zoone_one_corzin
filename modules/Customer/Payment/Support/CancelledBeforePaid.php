<?php

declare(strict_types=1);

namespace Modules\Customer\Payment\Support;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\Payment;
use App\Payment\CustomerPayable;
use App\Repositories\Contracts\PaymentRepositoryContract;
use App\Support\Money;
use Illuminate\Support\Collection;

/**
 * What the customer is told about store orders cancelled just before their
 * online payment arrived. None of them reached its store.
 *
 * ConfirmCheckoutPaymentAction sends such a payment back by itself, and the
 * payment becomes Refunded only when the gateway accepts it. Still Paid is
 * therefore a refund still owed, so the payment rows decide what is said about
 * the money, never the order's status.
 */
final readonly class CancelledBeforePaid
{
    private function __construct(
        private int $cancelled,
        private int $sent,
        private Money $refunded,
        private Money $held,
    ) {}

    /** Null when every order of the payment reached its store. */
    public static function of(CustomerPayable $payable): ?self
    {
        $orders = $payable->orders->filter(fn (Order $order): bool => $order->placed_at === null
            && in_array($order->status, [OrderStatus::Cancelled, OrderStatus::Refunded], true));

        if ($orders->isEmpty()) {
            return null;
        }

        $payments = app(PaymentRepositoryContract::class)->onlineAttemptsFor($orders->pluck('id')->all(), null, null);

        return new self(
            $orders->count(),
            $payable->orders->count() - $orders->count(),
            self::total($payments, PaymentStatus::Refunded),
            self::total($payments, PaymentStatus::Paid),
        );
    }

    public function message(): string
    {
        $orders = $this->cancelled.' '.str('order')->plural($this->cancelled);
        $were = $this->cancelled === 1 ? 'was' : 'were';

        return implode(' ', array_filter([
            match (true) {
                $this->sent > 0 => PaymentOutcome::sentToStores($this->sent)." {$orders} {$were} cancelled before your payment arrived.",
                $this->cancelled === 1 => 'This order was cancelled before your payment arrived.',
                default => "Your {$orders} were cancelled before your payment arrived.",
            },
            $this->refunded->isZero() ? null : $this->share($this->refunded).' has been refunded to your original payment method.',
            $this->held->isZero() ? null : $this->share($this->held).' has not been refunded yet. Please contact us through the Help Centre with your order number.',
            // Cancelled before the payment was opened, so it was not part of it.
            $this->sent > 0 && $this->refunded->isZero() && $this->held->isZero()
                ? 'You were not charged for '.($this->cancelled === 1 ? 'it.' : 'them.')
                : null,
        ]));
    }

    /** The whole payment, or the part of it that was for the cancelled orders. */
    private function share(Money $part): string
    {
        $whole = $this->sent === 0 && ($this->refunded->isZero() || $this->held->isZero());

        return $whole ? 'Your online payment of '.$part->format() : $part->format().' of your online payment';
    }

    /** @param  Collection<int, Payment>  $payments */
    private static function total(Collection $payments, PaymentStatus $status): Money
    {
        return Money::fromPaise((int) $payments->where('status', $status)->sum('amount_paise'));
    }
}
