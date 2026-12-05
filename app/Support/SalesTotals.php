<?php

declare(strict_types=1);

namespace App\Support;

/**
 * What a period sold: the four figures a marketplace report is read for, as one
 * value rather than four loose integers.
 *
 * **Delivered orders only.** The same rule as EarningsTotals and settlement,
 * deliberately: an order the customer has not received is not revenue, and a
 * report counting it would disagree with every other money figure in the
 * admin panel — which is the one thing a report may not do.
 *
 * Average order value is computed here rather than in SQL so it is derived
 * from the same two numbers the screen shows, and so a period with no orders
 * answers zero rather than dividing by it.
 */
final class SalesTotals
{
    private function __construct(
        public readonly int $orders,
        public readonly Money $gmv,
        public readonly Money $commission,
    ) {}

    public static function empty(): self
    {
        return new self(0, Money::zero(), Money::zero());
    }

    /** An aggregate row from ReportRepository. Null — no matching rows — is zero. */
    public static function fromAggregate(?object $row): self
    {
        if ($row === null) {
            return self::empty();
        }

        return new self(
            orders: (int) ($row->orders_count ?? 0),
            gmv: Money::fromPaise((int) ($row->gmv_paise ?? 0)),
            commission: Money::fromPaise((int) ($row->commission_paise ?? 0)),
        );
    }

    /** What the marketplace billed on average, per delivered order. */
    public function averageOrderValue(): Money
    {
        return $this->orders === 0
            ? Money::zero()
            : Money::fromPaise(intdiv($this->gmv->toPaise(), $this->orders));
    }

    /** What the stores were owed: GMV less the commission the platform kept. */
    public function storeShare(): Money
    {
        return $this->gmv->subtract($this->commission);
    }

    public function isEmpty(): bool
    {
        return $this->orders === 0;
    }
}
