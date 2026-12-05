<?php

declare(strict_types=1);

namespace Modules\Customer\Checkout\Livewire\Concerns;

use App\Enums\DeliveryType;
use App\Models\Cart;
use App\Repositories\Contracts\CartRepositoryContract;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Url;

/**
 * Which basket is being checked out, and how it will be fulfilled.
 *
 * One cart is one store, so checkout is always one basket — a customer holding
 * baskets at three stores places three orders. The basket is named in the URL
 * as `?basket=` so the cart screen can link straight to the right one, but it
 * is never trusted: every resolution goes through
 * CartRepository::allForCustomer(), which filters on customer_id, so another
 * account's cart id matches nothing and is a 404 rather than a row.
 *
 * Fulfilment is likewise checked against Seller::offers() before it is stored,
 * so the screen cannot put a pickup order in front of a delivery-only store.
 * PlaceOrderAction re-checks both anyway.
 *
 * Requires the host component to provide customerId(): CheckoutPage does.
 */
trait ChoosesABasket
{
    /** The basket to check out. Null means "the most recently touched one". */
    #[Url(as: 'basket')]
    public ?int $cartId = null;

    /** 'seller' or 'pickup'. Only ever a value this store actually offers. */
    public string $fulfilment = 'seller';

    /** @var Collection<int, Cart>|null */
    private ?Collection $basketsCache = null;

    private ?Cart $resolvedCart = null;

    private bool $cartResolved = false;

    public function chooseBasket(int $id): void
    {
        $cart = $this->baskets()->firstWhere('id', $id);

        // A basket id that is not in this customer's own collection does not
        // exist as far as this account is concerned.
        abort_if($cart === null, 404);

        $this->cartId = (int) $cart->id;
        $this->resolvedCart = $cart;
        $this->cartResolved = true;
        $this->fulfilment = $this->defaultFulfilment($cart)->value;
        $this->blocked = null;
    }

    public function chooseFulfilment(string $type): void
    {
        $chosen = DeliveryType::tryFrom($type);
        $cart = $this->cart();

        // `both` is what a store offers, not how one order is fulfilled, so it
        // is refused here the same way an unoffered option is.
        if ($chosen === null || $chosen === DeliveryType::Both || $cart === null) {
            return;
        }

        if (! $cart->seller->offers($chosen)) {
            return;
        }

        $this->fulfilment = $chosen->value;
        $this->blocked = null;
    }

    /** Every basket this customer is holding, newest first. One query. */
    private function baskets(): Collection
    {
        return $this->basketsCache ??= app(CartRepositoryContract::class)
            ->allForCustomer($this->customerId());
    }

    /**
     * The basket under checkout, or null when the customer holds none.
     *
     * Resolved out of the customer-scoped collection rather than by a fresh
     * lookup on the id, so the scoping cannot be forgotten and the page costs
     * one query however many times this is asked.
     */
    private function cart(): ?Cart
    {
        if ($this->cartResolved) {
            return $this->resolvedCart;
        }

        $this->cartResolved = true;

        if ($this->cartId === null) {
            return $this->resolvedCart = $this->baskets()->first();
        }

        $cart = $this->baskets()->firstWhere('id', $this->cartId);

        abort_if($cart === null, 404);

        return $this->resolvedCart = $cart;
    }

    /** Never `both`, and never a string the enum does not know. */
    private function deliveryType(): DeliveryType
    {
        return DeliveryType::tryFrom($this->fulfilment) === DeliveryType::Pickup
            ? DeliveryType::Pickup
            : DeliveryType::Seller;
    }

    /** Delivery where the store delivers, otherwise collection. */
    private function defaultFulfilment(?Cart $cart): DeliveryType
    {
        return $cart === null || $cart->seller->offers(DeliveryType::Seller)
            ? DeliveryType::Seller
            : DeliveryType::Pickup;
    }

    /**
     * The options this store really offers, in the order the screen shows
     * them. A store set to `both` yields two; a delivery-only store yields one.
     *
     * @return list<DeliveryType>
     */
    private function fulfilmentOptions(?Cart $cart): array
    {
        if ($cart === null) {
            return [];
        }

        return array_values(array_filter(
            [DeliveryType::Seller, DeliveryType::Pickup],
            fn (DeliveryType $type): bool => $cart->seller->offers($type),
        ));
    }
}
