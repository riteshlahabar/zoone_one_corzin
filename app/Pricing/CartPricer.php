<?php

declare(strict_types=1);

namespace App\Pricing;

use App\Enums\DeliveryType;
use App\Models\Cart;
use App\Models\CartLine;
use App\Pricing\Data\PricedCart;
use App\Pricing\Data\PricedLine;
use App\Support\Money;

/**
 * The one place a basket is turned into money.
 *
 * Checkout, the cart screen and PlaceOrderAction all price through here, so a
 * customer can never be shown one grand total and charged another. Only the
 * lines the customer ticked count; the rest are priced for display only.
 *
 * No commission and no tax: commission is snapshotted per line at placement by
 * OrderLineData and is none of the customer's business, and there is no tax
 * column on an order to put a tax figure in.
 */
final class CartPricer
{
    public function __construct(private readonly DeliveryFeeCalculator $deliveryFees) {}

    /**
     * $onlyLineId is "Buy Now": just that line is priced, as if it were the
     * only one ticked, and the other lines and their ticks are left alone.
     */
    public function price(Cart $cart, DeliveryType $deliveryType, ?int $onlyLineId = null): PricedCart
    {
        $cart->loadMissing(['seller', 'lines.item.parent']);

        $lines = $cart->lines
            ->when($onlyLineId !== null, fn ($lines) => $lines->where('id', $onlyLineId))
            ->map(fn (CartLine $line): PricedLine => PricedLine::fromCartLine($line, $onlyLineId !== null ? true : null))
            ->all();

        $itemsTotal = $this->itemsTotal($lines);
        // Nothing ticked here means no order from this store, so no fee either.
        $anyTicked = array_filter($lines, fn (PricedLine $line): bool => $line->selected) !== [];
        $deliveryFee = $anyTicked ? $this->deliveryFees->for($cart->seller, $deliveryType) : Money::zero();

        return new PricedCart(
            seller: $cart->seller,
            lines: array_values($lines),
            deliveryType: $deliveryType,
            itemsTotal: $itemsTotal,
            deliveryFee: $deliveryFee,
            grandTotal: $itemsTotal->add($deliveryFee),
            minOrder: $cart->seller->minOrder(),
        );
    }

    /** @param  list<PricedLine>  $lines */
    private function itemsTotal(array $lines): Money
    {
        $total = Money::zero();

        foreach ($lines as $line) {
            if ($line->selected && $line->isAvailable()) {
                $total = $total->add($line->lineTotal);
            }
        }

        return $total;
    }
}
