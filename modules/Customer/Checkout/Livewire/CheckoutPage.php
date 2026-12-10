<?php

declare(strict_types=1);

namespace Modules\Customer\Checkout\Livewire;

use App\Actions\Order\Data\PlaceOrderData;
use App\Actions\Order\PlaceOrderAction;
use App\Coupon\BasketCoupon;
use App\Enums\DeliveryType;
use App\Exceptions\CheckoutBlockedException;
use App\Models\Address;
use App\Models\Cart;
use App\Pricing\CartPricer;
use App\Repositories\Contracts\AddressRepositoryContract;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Checkout — one basket becoming one order.
 *
 * The screen holds no money. Every rupee on it is CartPricer's answer,
 * recomputed from the catalog on each render, and the figure the customer is
 * actually charged is recomputed a third time inside PlaceOrderAction from the
 * line snapshots it writes. There is no total, price or fee property here, so
 * there is nothing a tampered request could post: the only values this
 * component sends to the domain are a cart id, an address id and a fulfilment
 * choice, and all three are resolved against the signed-in account first.
 *
 * It also decides nothing. Whether this order may be placed at all — store
 * open, basket buyable, floor met, address serviceable — is PlaceOrderAction's
 * answer, and its refusal is shown to the customer exactly as written. The
 * screen disables the button early where it already knows, but never substitutes
 * its own judgement for the domain's.
 *
 * Reading and switching baskets is ChoosesABasket; the address book and the
 * inline add-address form are ChoosesTheDeliveryAddress.
 */
#[Layout('customer::layouts.app')]
#[Title('Checkout — ZOONE ONE')]
final class CheckoutPage extends Component
{
    use Concerns\ChoosesABasket;
    use Concerns\ChoosesTheDeliveryAddress;

    /** The last refusal, shown as the domain wrote it. */
    public ?string $blocked = null;

    public function mount(): void
    {
        $cart = $this->cart();

        $this->fulfilment = $this->defaultFulfilment($cart)->value;

        $default = app(AddressRepositoryContract::class)
            ->defaultForCustomer($this->customerId());

        $this->addressId = $default === null ? null : (int) $default->id;
    }

    public function render(): View
    {
        $cart = $this->cart();
        $addresses = app(AddressRepositoryContract::class)
            ->allForCustomer($this->customerId());
        $priced = $cart === null ? null : app(CartPricer::class)->price($cart, $this->deliveryType());

        return view('customer::checkout.page', [
            'cart' => $cart,
            'priced' => $priced,
            'coupon' => $cart === null ? null : app(BasketCoupon::class)->quote($cart, $priced),
            'baskets' => $this->baskets(),
            'options' => $this->fulfilmentOptions($cart),
            'addresses' => $this->matchingAddresses($addresses),
            'addressCount' => $addresses->count(),
            'isDelivery' => $this->deliveryType() !== DeliveryType::Pickup,
        ]);
    }

    /**
     * Hands the basket to PlaceOrderAction and goes to the confirmation.
     *
     * No total is passed and none is checked: the action prices the cart again
     * and writes the five money columns from the line snapshots, so a price
     * that changed while this page sat open is the price on the order. The
     * address is re-resolved through the customer-scoped repository on the way
     * in, and the action asserts the ownership a second time.
     */
    public function placeOrder(): void
    {
        $cart = $this->cart();

        if ($cart === null) {
            $this->blocked = 'Your basket is empty.';

            return;
        }

        $address = $this->addressForOrder();

        if ($this->deliveryType() !== DeliveryType::Pickup && $address === null) {
            return;
        }

        try {
            $order = app(PlaceOrderAction::class)->handle($this->orderData($cart, $address));
        } catch (CheckoutBlockedException $e) {
            // The domain refused after the screen was drawn — the store closed,
            // an item sold out, the price moved. Report it, write nothing.
            $this->blocked = $e->getMessage();

            return;
        }

        $this->redirectRoute(
            'customer.order.confirmation',
            ['id' => $order->id],
            navigate: false,
        );
    }

    private function orderData(Cart $cart, ?Address $address): PlaceOrderData
    {
        return $this->deliveryType() === DeliveryType::Pickup
            ? PlaceOrderData::pickup($cart)
            : PlaceOrderData::delivery($cart, $address);
    }

    /**
     * The address this order will be sent to, or null on a pickup order and on
     * a delivery order with nothing chosen yet — which is reported here rather
     * than left to the action, so the customer is scrolled to the card they
     * have to fill in.
     */
    private function addressForOrder(): ?Address
    {
        if ($this->deliveryType() === DeliveryType::Pickup) {
            return null;
        }

        if ($this->addressId === null) {
            $this->blocked = 'Choose a delivery address before placing the order.';
            $this->dispatch('crud-focus-invalid', field: 'addressId');

            return null;
        }

        return $this->addressOrFail($this->addressId);
    }

    private function customerId(): int
    {
        return (int) Auth::id();
    }
}
