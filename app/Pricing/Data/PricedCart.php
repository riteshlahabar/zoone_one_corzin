<?php

declare(strict_types=1);

namespace App\Pricing\Data;

use App\Enums\DeliveryType;
use App\Models\Seller;
use App\Support\Money;

/**
 * A cart with every figure the checkout screen and PlaceOrderAction need,
 * computed once. Totals cover the available lines only, so an item that went
 * out of stock while the cart sat there is never charged for.
 *
 * Nothing here is stored. Ask CartPricer again and the answer reflects the
 * catalog as it stands then.
 */
final readonly class PricedCart
{
    /** @param  list<PricedLine>  $lines */
    public function __construct(
        public Seller $seller,
        public array $lines,
        public DeliveryType $deliveryType,
        public Money $itemsTotal,
        public Money $deliveryFee,
        public Money $grandTotal,
        public Money $minOrder,
    ) {}

    public function isEmpty(): bool
    {
        return $this->lines === [];
    }

    /** @return list<PricedLine> */
    public function availableLines(): array
    {
        return array_values(array_filter($this->lines, fn (PricedLine $line): bool => $line->isAvailable()));
    }

    /** @return list<PricedLine> */
    public function unavailableLines(): array
    {
        return array_values(array_filter($this->lines, fn (PricedLine $line): bool => ! $line->isAvailable()));
    }

    public function hasUnavailableLines(): bool
    {
        return $this->unavailableLines() !== [];
    }

    /** Units the customer would actually be charged for — the header badge. */
    public function quantity(): int
    {
        return array_sum(array_map(fn (PricedLine $line): int => $line->quantity, $this->availableLines()));
    }

    /** The store's floor is on the goods, not on the delivery fee. */
    public function meetsMinimum(): bool
    {
        return ! $this->minOrder->greaterThan($this->itemsTotal);
    }

    /** How much more is needed to reach the floor. Zero once it is met. */
    public function shortfall(): Money
    {
        return $this->meetsMinimum()
            ? Money::zero()
            : $this->minOrder->subtract($this->itemsTotal);
    }
}
