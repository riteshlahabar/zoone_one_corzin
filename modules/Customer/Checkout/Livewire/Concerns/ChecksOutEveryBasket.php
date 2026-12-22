<?php

declare(strict_types=1);

namespace Modules\Customer\Checkout\Livewire\Concerns;

use App\Coupon\BasketCoupon;
use App\Enums\CouponAppliesTo;
use App\Enums\DeliveryType;
use App\Models\Cart;
use App\Models\CartLine;
use App\Pricing\CartPricer;
use App\Repositories\Contracts\CartRepositoryContract;
use App\Repositories\Contracts\CouponRepositoryContract;
use App\Support\IstDate;
use App\Support\Money;
use Illuminate\Database\Eloquent\Collection;

/**
 * Decision #57: one common checkout for every store basket the customer
 * holds. Each basket stays one store and becomes its own order, with its own
 * fulfilment, delivery fee, coupon (#68) and minimum order (#69).
 *
 * The baskets are always CartRepository::allForCustomer(), which filters on
 * customer_id, so no id in the request can reach another account's cart. The
 * only per-store value the browser holds is the fulfilment choice, keyed by
 * cart id and checked against what that store offers.
 */
trait ChecksOutEveryBasket
{
    /** @var array<int|string, string> Fulfilment per cart id: seller | pickup. */
    public array $fulfilments = [];

    private ?Collection $basketsCache = null;

    public function chooseFulfilment(int $cartId, string $type): void
    {
        $cart = $this->baskets()->firstWhere('id', $cartId);

        // Not one of this customer's baskets: it does not exist for them.
        abort_if($cart === null, 404);

        $chosen = DeliveryType::tryFrom($type);

        // `both` is what a store offers, not how one order is fulfilled.
        if ($chosen === null || $chosen === DeliveryType::Both || ! $cart->seller->offers($chosen)) {
            return;
        }

        $this->fulfilments[$cartId] = $chosen->value;
        $this->blocked = null;
    }

    /**
     * Every basket of the signed-in customer with at least one ticked line,
     * one per store, read from the database on every request — the ticks are
     * never taken from the browser. A store with nothing ticked is left out.
     * On "Buy Now" it is only the basket holding that one line.
     */
    private function baskets(): Collection
    {
        return $this->basketsCache ??= app(CartRepositoryContract::class)
            ->allForCustomer($this->customerId())
            ->filter(fn (Cart $cart): bool => $this->linesBought($cart)->isNotEmpty())
            ->values();
    }

    /**
     * The lines this checkout buys from one basket: its ticked ones, or on
     * "Buy Now" ($buyLineId, set server-side and locked) just that one line,
     * whatever the other ticks are.
     *
     * @return \Illuminate\Support\Collection<int, CartLine>
     */
    private function linesBought(Cart $cart): \Illuminate\Support\Collection
    {
        return $cart->lines
            ->filter(fn (CartLine $line): bool => $this->buyLineId === null
                ? (bool) $line->selected
                : (int) $line->id === $this->buyLineId)
            ->values()
            ->toBase();
    }

    /**
     * What is being bought, as line id and quantity per ticked line. The page
     * keeps the one it was drawn with, so a tick or quantity changed in
     * another tab is refused at Place order instead of silently ordered.
     */
    private function selectionFingerprint(): string
    {
        return sha1($this->baskets()
            ->flatMap(fn (Cart $cart) => $this->linesBought($cart)
                ->map(fn (CartLine $line): string => $line->id.'x'.$line->quantity))
            ->sort()
            ->implode(','));
    }

    private function rememberFulfilments(): void
    {
        foreach ($this->baskets() as $cart) {
            $this->fulfilments[$cart->id] ??= $this->defaultFulfilment($cart)->value;
        }
    }

    private function deliveryTypeFor(Cart $cart): DeliveryType
    {
        $chosen = DeliveryType::tryFrom((string) ($this->fulfilments[$cart->id] ?? ''));

        if ($chosen === DeliveryType::Pickup && $cart->seller->offers(DeliveryType::Pickup)) {
            return DeliveryType::Pickup;
        }

        return $this->defaultFulfilment($cart) === DeliveryType::Pickup && $chosen !== DeliveryType::Seller
            ? DeliveryType::Pickup
            : DeliveryType::Seller;
    }

    private function defaultFulfilment(Cart $cart): DeliveryType
    {
        return $cart->seller->offers(DeliveryType::Seller) ? DeliveryType::Seller : DeliveryType::Pickup;
    }

    /** @return list<DeliveryType> */
    private function fulfilmentOptions(Cart $cart): array
    {
        return array_values(array_filter(
            [DeliveryType::Seller, DeliveryType::Pickup],
            fn (DeliveryType $type): bool => $cart->seller->offers($type),
        ));
    }

    /**
     * One priced entry per store, and the totals across them. Every figure is
     * CartPricer's and BasketCoupon's quote; PlaceOrderAction prices each
     * basket again when it becomes an order.
     *
     * @return array{stores: list<array<string, mixed>>, itemsTotal: Money, deliveryFee: Money, discount: Money, payable: Money, ready: bool, anyDelivery: bool}
     */
    private function checkoutStores(): array
    {
        $zero = Money::zero();
        $totals = ['itemsTotal' => $zero, 'deliveryFee' => $zero, 'discount' => $zero, 'payable' => $zero];
        $stores = [];
        $ready = true;
        $anyDelivery = false;

        foreach ($this->baskets() as $cart) {
            $type = $this->deliveryTypeFor($cart);
            $priced = app(CartPricer::class)->price($cart, $type, $this->buyLineId);
            $coupon = app(BasketCoupon::class)->quote($cart, $priced);
            $discount = $coupon?->discount ?? $zero;
            $payable = $priced->grandTotal->subtract($discount);
            $storeReady = $priced->meetsMinimum() && ! $priced->hasUnavailableLines() && ! $priced->isEmpty()
                && ($coupon === null || $coupon->applies());

            $stores[] = [
                'cart' => $cart, 'priced' => $priced, 'coupon' => $coupon, 'discount' => $discount,
                'offers' => app(CouponRepositoryContract::class)
                    ->liveForSeller((int) $cart->seller_id, IstDate::now(), CouponAppliesTo::Products),
                'payable' => $payable, 'type' => $type, 'options' => $this->fulfilmentOptions($cart),
                'ready' => $storeReady,
            ];

            $totals['itemsTotal'] = $totals['itemsTotal']->add($priced->itemsTotal);
            $totals['deliveryFee'] = $totals['deliveryFee']->add($priced->deliveryFee);
            $totals['discount'] = $totals['discount']->add($discount);
            $totals['payable'] = $totals['payable']->add($payable);
            $ready = $ready && $storeReady;
            $anyDelivery = $anyDelivery || $type !== DeliveryType::Pickup;
        }

        return [...$totals, 'stores' => $stores, 'ready' => $ready && $stores !== [], 'anyDelivery' => $anyDelivery];
    }
}
