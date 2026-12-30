<?php

declare(strict_types=1);

namespace Modules\Customer\Checkout\Livewire;

use App\Actions\Order\Data\PlaceOrderData;
use App\Actions\Order\PlaceOrderAction;
use App\Enums\DeliveryType;
use App\Exceptions\CheckoutBlockedException;
use App\Models\Address;
use App\Models\Cart;
use App\Payment\OnlinePayments;
use App\Repositories\Contracts\AddressRepositoryContract;
use App\Repositories\Contracts\CartRepositoryContract;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;
use Modules\Customer\Payment\Livewire\Concerns\TakesPayment;

/**
 * Checkout — every store basket at once, one order per store (decision #57).
 *
 * The screen holds no money. Every rupee on it is CartPricer's answer,
 * recomputed from the catalog on each render, and the figure each order is
 * charged is recomputed again inside PlaceOrderAction from the line snapshots
 * it writes. The only values this component sends to the domain are cart ids
 * from the customer's own baskets, an address id, and a fulfilment choice and
 * coupon code per store, each resolved against the signed-in account first.
 *
 * It decides nothing either. Whether a store's order may be placed — store
 * open, basket buyable, its own minimum met, address serviceable — is
 * PlaceOrderAction's answer. All orders are placed in one transaction: if one
 * store refuses, none is placed and the refusal is shown, naming the store.
 */
#[Layout('customer::layouts.app')]
#[Title('Checkout')]
final class CheckoutPage extends Component
{
    use Concerns\ChangesCouponsAtCheckout;
    use Concerns\ChecksOutEveryBasket;
    use Concerns\ChoosesTheDeliveryAddress;
    use Concerns\StopsForADeletedCoupon;
    use TakesPayment;

    /** The last refusal, shown as the domain wrote it. */
    public ?string $blocked = null;

    /** Requirement 7.1–7.2: 'online' or 'cod'. */
    public string $paymentMethod = 'cod';

    /**
     * The ticked lines this page was drawn with (ChecksOutEveryBasket::
     * selectionFingerprint). Locked: the browser holds it but cannot change it.
     */
    #[Locked]
    public string $shownSelection = '';

    /**
     * "Buy Now" (`/checkout?buy={cart line id}`): this checkout buys only that
     * line and leaves the rest of the cart and its ticks alone. Read once in
     * mount() and locked; the line is only ever looked for among this
     * customer's own baskets, so another account's id finds nothing.
     */
    #[Locked]
    public ?int $buyLineId = null;

    public function mount(): void
    {
        $buy = request()->query('buy');
        $this->buyLineId = is_string($buy) && ctype_digit($buy) ? (int) $buy : null;
        $this->applyPendingCoupons();
        $this->rememberFulfilments();
        $this->shownSelection = $this->selectionFingerprint();

        $default = app(AddressRepositoryContract::class)
            ->defaultForCustomer($this->customerId());

        $this->addressId = $default === null ? null : (int) $default->id;

        if (app(OnlinePayments::class)->available()) {
            $this->paymentMethod = 'online';
        }
    }

    public function render(): View
    {
        $this->rememberFulfilments();
        $addresses = app(AddressRepositoryContract::class)
            ->allForCustomer($this->customerId());
        $checkout = $this->checkoutStores();
        $this->rememberShownCoupons($checkout['stores']);
        $onlineAvailable = app(OnlinePayments::class)->canCollect($checkout['payable']);

        return view('customer::checkout.page', [
            'checkout' => $checkout,
            'buyNow' => $this->buyLineId !== null,
            // Only asked when nothing is ticked: says "tick something", not "empty".
            'cartHasItems' => $checkout['stores'] === []
                && app(CartRepositoryContract::class)->unitsForCustomer($this->customerId()) > 0,
            'addresses' => $this->matchingAddresses($addresses),
            'addressCount' => $addresses->count(),
            'onlineAvailable' => $onlineAvailable,
            'payOnline' => $onlineAvailable && $this->paymentMethod === PlaceOrderData::ONLINE,
            'simulated' => app(OnlinePayments::class)->isSimulated(),
        ]);
    }

    /**
     * Places one order per store basket, all or none.
     *
     * No total is passed and none is checked: each order is priced again
     * inside PlaceOrderAction. A second click finds nothing ticked (each
     * order removes the lines it bought), so the same items cannot be ordered
     * twice; while a payment is open here it does nothing at all.
     */
    public function placeOrder(): void
    {
        if ($this->payReference !== null) {
            return;
        }

        $baskets = $this->baskets();

        if ($baskets->isEmpty()) {
            $this->blocked = $this->buyLineId === null
                ? 'Nothing is ticked in your cart. Tick the products you want to buy, then check out.'
                : 'That item is no longer in your cart. It may have been ordered or removed.';

            return;
        }

        // The ticks are read again from the database; if they are not what
        // this page showed, nothing is ordered and the page shows the new ones.
        $now = $this->selectionFingerprint();

        if (! hash_equals($this->shownSelection, $now)) {
            $this->shownSelection = $now;
            $this->blocked = CheckoutBlockedException::selectionChanged()->getMessage();

            return;
        }

        if ($this->aShownCouponIsDeleted($baskets) || $this->hasUnappliedCode($baskets)) {
            return;
        }

        $needsAddress = $baskets->contains(fn (Cart $cart): bool => $this->deliveryTypeFor($cart) !== DeliveryType::Pickup);
        $address = $needsAddress ? $this->addressForOrder() : null;

        if ($needsAddress && $address === null) {
            return;
        }

        $current = null;
        // A coupon may leave nothing to collect online; those orders go as COD.
        $online = $this->paymentMethod === PlaceOrderData::ONLINE
            && app(OnlinePayments::class)->canCollect($this->checkoutStores()['payable']);
        // Requirement 7.3: every store order of this checkout shares one reference.
        $reference = strtoupper(Str::random(12));

        try {
            $orders = DB::transaction(function () use ($baskets, $address, &$current, $online, $reference): array {
                $orders = [];

                foreach ($baskets as $cart) {
                    $current = $cart;
                    $orders[] = app(PlaceOrderAction::class)->handle(
                        $this->orderData($cart, $address)->paidBy($online ? PlaceOrderData::ONLINE : PlaceOrderData::COD, $reference),
                    );
                }

                return $orders;
            });
        } catch (CheckoutBlockedException $e) {
            // One store refused after the screen was drawn — closed, sold out,
            // price moved. Nothing was placed; say which store and why.
            $store = (string) $current?->seller?->store_name;
            $this->blocked = $store !== '' && ! str_contains($e->getMessage(), $store)
                ? $store.': '.$e->getMessage()
                : $e->getMessage();
            $this->basketsCache = null;

            return;
        }

        if ($online) {
            // The bought lines have left the cart, and this page stays open for the payment.
            $this->dispatch('cart-changed');
            // One payment for every store order; the orders reach the stores once paid.
            $this->openPayment($reference);

            return;
        }

        if (count($orders) === 1) {
            $this->redirectRoute('customer.order.confirmation', ['id' => $orders[0]->id], navigate: false);

            return;
        }

        session()->flash('success', count($orders).' orders placed, one for each store: '
            .collect($orders)->map(fn ($order): string => (string) $order->order_number)->implode(', ').'.');
        $this->redirectRoute('customer.orders', navigate: false);
    }

    private function orderData(Cart $cart, ?Address $address): PlaceOrderData
    {
        return $this->deliveryTypeFor($cart) === DeliveryType::Pickup
            ? PlaceOrderData::pickup($cart)->onlyLine($this->buyLineId)
            : PlaceOrderData::delivery($cart, $address)->onlyLine($this->buyLineId);
    }

    /**
     * The delivery address, or null with the reason shown when none is
     * chosen — so the customer is scrolled to the card they have to fill in.
     */
    private function addressForOrder(): ?Address
    {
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
