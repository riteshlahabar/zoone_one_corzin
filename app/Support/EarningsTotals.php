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

    public function isEmpty(): bool
    {
        return $this->orders === 0;
    }
}
