<?php

declare(strict_types=1);

namespace App\Support;

/**
 * What a set of delivered orders earned: the three money figures and the count
 * behind them, as one value rather than four loose integers.
 *
 * Built from an aggregate row, so the arithmetic happens once in SQL and never
 * again in a screen. Every figure is integer paise wrapped in Money, so no
 * earnings total can be formatted two different ways in two places.
 *
 * net is gross − commission + delivery by construction: every figure is summed
 * from the snapshot columns the order already carries, never recomputed from a
 * slab. The delivery fee is part of net because the store delivered the order
 * itself — App\Actions\Order\Data\OrderTotals is where that rule is written.
 */
final class EarningsTotals
{
    private function __construct(
        public readonly int $orders,
        public readonly Money $gross,
        public readonly Money $commission,
        public readonly Money $delivery,
        public readonly Money $net,
        // Completed service bookings in the same window (requirement 9.3);
        // their visit fee is carried in $delivery, as the store keeps it too.
        public readonly int $bookings = 0,
    ) {}

    public static function empty(): self
    {
        return new self(0, Money::zero(), Money::zero(), Money::zero(), Money::zero());
    }

    /**
     * An aggregate row from OrderRepository. Null — no matching orders at all
     * on some drivers — is the same thing as zero.
     */
    public static function fromAggregate(?object $row): self
    {
        if ($row === null) {
            return self::empty();
        }

        return new self(
            orders: (int) ($row->orders_count ?? 0),
            gross: Money::fromPaise((int) ($row->gross_paise ?? 0)),
            commission: Money::fromPaise((int) ($row->commission_paise ?? 0)),
            delivery: Money::fromPaise((int) ($row->delivery_paise ?? 0)),
            net: Money::fromPaise((int) ($row->net_paise ?? 0)),
        );
    }

    /** A booking aggregate row from BookingRepository::earningsTotals(). */
    public static function fromBookingAggregate(?object $row): self
    {
        if ($row === null) {
            return self::empty();
        }

        return new self(
            orders: 0,
            gross: Money::fromPaise((int) ($row->gross_paise ?? 0)),
            commission: Money::fromPaise((int) ($row->commission_paise ?? 0)),
            delivery: Money::fromPaise((int) ($row->delivery_paise ?? 0)),
            net: Money::fromPaise((int) ($row->net_paise ?? 0)),
            bookings: (int) ($row->bookings_count ?? 0),
        );
    }

    /** Orders and bookings of the same window, added together. */
    public function plus(self $other): self
    {
        return new self(
            orders: $this->orders + $other->orders,
            gross: $this->gross->add($other->gross),
            commission: $this->commission->add($other->commission),
            delivery: $this->delivery->add($other->delivery),
            net: $this->net->add($other->net),
            bookings: $this->bookings + $other->bookings,
        );
    }

    /**
     * What customers paid: goods and services after the store's coupons, plus
     * the delivery and visit fees the store keeps. Less commission, this is
     * net — and it is the GMV the admin reports show for the same rows.
     */
    public function sales(): Money
    {
        return $this->gross->add($this->delivery);
    }

    /**
     * "3 orders delivered · 1 booking completed". The first side is always
     * said, even at zero; the other only when it has any. A service store
     * leads with its bookings.
     */
    public function countLabel(string $suffix = '', bool $bookingsFirst = false): string
    {
        $orders = $this->orders.' '.str('order')->plural($this->orders).' delivered';
        $bookings = $this->bookings.' '.str('booking')->plural($this->bookings).' completed';

        $parts = $bookingsFirst
            ? [$bookings, ...($this->orders > 0 ? [$orders] : [])]
            : [$orders, ...($this->bookings > 0 ? [$bookings] : [])];

        return implode(' · ', $parts).$suffix;
    }

    public function isEmpty(): bool
    {
        return $this->orders === 0 && $this->bookings === 0;
    }
}
