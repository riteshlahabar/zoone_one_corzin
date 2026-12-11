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
 * customer can never be shown one grand total and charged another.
 *
 * No commission and no tax: commission is snapshotted per line at placement by
 * OrderLineData and is none of the customer's business, and there is no tax
 * column on an order to put a tax figure in.
 */
final class CartPricer
{
    public function __construct(private readonly DeliveryFeeCalculator $deliveryFees) {}

    public function price(Cart $cart, DeliveryType $deliveryType): PricedCart
    {
        $cart->loadMissing(['seller.superCategory', 'lines.item.parent']);

        $lines = $cart->lines
            ->map(fn (CartLine $line): PricedLine => PricedLine::fromCartLine($line))
            ->all();

        $itemsTotal = $this->itemsTotal($lines);
        $deliveryFee = $this->deliveryFees->for($cart->seller, $deliveryType);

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
            if ($line->isAvailable()) {
                $total = $total->add($line->lineTotal);
            }
        }

        return $total;
    }
}
