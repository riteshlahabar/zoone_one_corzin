<?php

declare(strict_types=1);

namespace Modules\Customer\Cart\Livewire\Concerns;

use App\Coupon\BasketCoupon;
use App\Enums\CouponAppliesTo;
use App\Enums\DeliveryType;
use App\Models\Cart;
use App\Pricing\CartPricer;
use App\Pricing\Data\PricedCart;
use App\Pricing\Data\PricedLine;
use App\Repositories\Contracts\CartRepositoryContract;
use App\Repositories\Contracts\CouponRepositoryContract;
use App\Support\IstDate;
use App\Support\Money;
use App\TableBooking\TableBookingDoor;

/**
 * The read side of the basket screen.
 *
 * Every basket comes from CartRepository::allForCustomer(), which filters on
 * customer_id, and every figure comes from CartPricer. Nothing is cached on the
 * component: a seller who repriced an item while the page sat open is quoted
 * on the next render, which is the whole reason carts carry no money columns.
 *
 * Only ticked lines are priced into the totals. A store with nothing ticked
 * is left out of the checkout: no order, no fee, no coupon.
 *
 * Requires the host component to provide customerId(): CartPage does.
 */
trait PricesTheBaskets
{
    /**
     * One entry per store the customer is holding a basket at, newest first.
     *
     * The Cart model travels alongside its PricedCart because the screen needs
     * the cart id for its Clear and Checkout controls, and PricedCart — which
     * is the money, not the row — deliberately does not carry one. `ready` is
     * resolved here rather than in the view so the template asks a question
     * instead of making a decision; PlaceOrderAction still has the last word.
     *
     * @return list<array{cart: Cart, priced: PricedCart, ready: bool, takesTables: bool}>
     */
    private function baskets(): array
    {
        $pricer = app(CartPricer::class);
        $coupons = app(BasketCoupon::class);
        $offers = app(CouponRepositoryContract::class);

        return app(CartRepositoryContract::class)
            ->allForCustomer($this->customerId())
            ->map(function (Cart $cart) use ($pricer, $coupons, $offers): array {
                $priced = $pricer->price($cart, $this->previewFulfilment($cart));

                return [
                    'cart' => $cart,
                    'priced' => $priced,
                    'ready' => $this->isCheckoutReady($priced),
                    // Nothing ticked: the store's coupon waits for a later order.
                    'coupon' => $priced->isEmpty() ? null : $coupons->quote($cart, $priced),
                    'offers' => $offers->liveForSeller((int) $cart->seller_id, IstDate::now(), CouponAppliesTo::Products),
                    // A restaurant taking bookings: its dishes can be ordered with a table.
                    'takesTables' => app(TableBookingDoor::class)->isOpenAt($cart->seller),
                ];
            })
            ->values()
            ->all();
    }

    /**
     * Which fulfilment the preview is priced at. Checkout is where the customer
     * chooses; here the screen shows the store's own default, so a pickup-only
     * store is never quoted a delivery fee it does not charge.
     */
    private function previewFulfilment(Cart $cart): DeliveryType
    {
        return $cart->seller->offers(DeliveryType::Seller)
            ? DeliveryType::Seller
            : DeliveryType::Pickup;
    }

    private function isCheckoutReady(PricedCart $priced): bool
    {
        return ! $priced->isEmpty()
            && ! $priced->hasUnavailableLines()
            && $priced->meetsMinimum();
    }

    /**
     * The "all baskets" strip in the aside. Addition of figures CartPricer has
     * already produced, in integer paise through Money — no rate, fee or
     * discount is derived here, because across stores there is nothing to
     * derive: each store is charged and paid out on its own order.
     *
     * `units` counts the whole cart (as the header badge does); every money
     * figure counts the ticked lines only. Checkout opens when at least one
     * store has ticked products and every such store is ready.
     *
     * @param  list<array{cart: Cart, priced: PricedCart, ready: bool}>  $baskets
     * @return array{itemsTotal: Money, deliveryFee: Money, discount: Money, grandTotal: Money, units: int, ticked: int, stores: int, orders: int, canCheckout: bool}
     */
    private function rollup(array $baskets): array
    {
        $itemsTotal = Money::zero();
        $deliveryFee = Money::zero();
        $discount = Money::zero();
        $grandTotal = Money::zero();
        $units = 0;
        $ticked = 0;
        $orders = 0;
        $allReady = true;

        foreach ($baskets as $basket) {
            $priced = $basket['priced'];
            $units += array_sum(array_map(fn (PricedLine $line): int => $line->quantity, $priced->lines));

            if ($priced->isEmpty()) {
                continue;
            }

            $basketDiscount = $basket['coupon']?->discount ?? Money::zero();

            $itemsTotal = $itemsTotal->add($priced->itemsTotal);
            $deliveryFee = $deliveryFee->add($priced->deliveryFee);
            $discount = $discount->add($basketDiscount);
            $grandTotal = $grandTotal->add($priced->grandTotal)->subtract($basketDiscount);
            $ticked += $priced->quantity();
            $orders++;
            $allReady = $allReady && $basket['ready'];
        }

        return [
            'itemsTotal' => $itemsTotal,
            'deliveryFee' => $deliveryFee,
            'discount' => $discount,
            'grandTotal' => $grandTotal,
            'units' => $units,
            'ticked' => $ticked,
            'stores' => count($baskets),
            'orders' => $orders,
            'canCheckout' => $orders > 0 && $allReady,
        ];
    }
}
