<?php

declare(strict_types=1);

namespace App\Actions\Order;

use App\Actions\Cart\RemoveBoughtLinesAction;
use App\Actions\Order\Data\DeliveryAddressData;
use App\Actions\Order\Data\OrderLineData;
use App\Actions\Order\Data\OrderTotals;
use App\Actions\Order\Data\PlaceOrderData;
use App\Coupon\BasketCoupon;
use App\Exceptions\CheckoutBlockedException;
use App\Models\CommissionSlab;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Seller;
use App\Pricing\CartPricer;
use App\Pricing\Data\PricedCart;
use App\Pricing\Data\PricedLine;
use App\Pricing\DeliveryFeeCalculator;
use App\Repositories\Contracts\SellerRepositoryContract;
use App\Serviceability\ServiceabilityChecker;
use App\Support\GstRateResolver;
use App\Support\GstSupply;
use App\Support\KycRequirement;
use App\Support\OrderNumber;
use App\Support\OrderQuantityLimit;
use App\Support\SubscriptionGate;
use Illuminate\Support\Facades\DB;

/**
 * A customer placing one basket as one order — its ticked lines only; the
 * unticked ones stay in the cart (CartPricer leaves them out of every total).
 *
 * Decision 05-12: payment is offline for now (cash or transfer on handover),
 * so the order goes straight to the seller. It is written at the column
 * default, pending_payment, and handed to MarkOrderPlacedAction in the same
 * transaction, which moves it to placed through the state machine and stamps
 * placed_at. No admin step sits between the customer and the seller.
 *
 * When Razorpay arrives, this hand-off moves back to VerifyPaymentAction and
 * the order waits at pending_payment until the money is captured.
 *
 * Every refusal is checked here and not only on the screen, because the screen
 * is not the only caller it will ever have. The checks run in the order a
 * customer would meet them: can this store take this order at all, is the
 * basket still buyable, is it big enough, and can it be delivered there.
 *
 * Totals come from the line snapshots through OrderTotals, and the lines from
 * OrderLineData — so the commission charged is the slab that was live today,
 * copied onto the row beside the amount it produced.
 */
final class PlaceOrderAction
{
    public function __construct(
        private readonly CartPricer $pricer,
        private readonly DeliveryFeeCalculator $deliveryFees,
        private readonly ServiceabilityChecker $serviceability,
        private readonly SellerRepositoryContract $sellers,
        private readonly RemoveBoughtLinesAction $removeBought,
        private readonly MarkOrderPlacedAction $markPlaced,
        private readonly DeductOrderStockAction $deductStock,
        private readonly GstRateResolver $gstRates,
        private readonly GstSupply $gstSupply,
        private readonly BasketCoupon $basketCoupon,
    ) {}

    /** @throws CheckoutBlockedException */
    public function handle(PlaceOrderData $data): Order
    {
        $cart = $data->cart->loadMissing(['seller', 'lines.item']);
        $seller = $cart->seller;

        $this->assertStoreCanTake($seller, $data);

        $priced = $this->pricer->price($cart, $data->deliveryType, $data->onlyLineId);

        $this->assertBasketIsBuyable($priced);
        $this->assertMinimumMet($priced, $seller->store_name);

        $delivery = $this->resolveDelivery($seller, $data);
        // Point 78: commission per line, at the rate of the line's own
        // marketplace category (a store may sell in several categories).
        $slabs = array_map(
            fn (PricedLine $line): CommissionSlab => $this->resolveSlab($seller, $this->marketplaceCategoryOf($line)),
            $priced->availableLines(),
        );

        $lines = array_map(
            fn (PricedLine $line, CommissionSlab $slab): OrderLineData => OrderLineData::fromItem(
                $line->item,
                $line->quantity,
                $slab,
                $this->gstRates->bpsFor($line->item, $seller),
            ),
            $priced->availableLines(),
            $slabs,
        );

        // Seller coupon: re-checked here, then shared across the lines so
        // commission and GST are taken on the discounted amounts.
        $coupon = $this->basketCoupon->forCheckout($cart, $priced);
        $lines = $this->basketCoupon->allocate($lines, $coupon, $slabs);

        $totals = OrderTotals::fromLines(
            $lines,
            $priced->deliveryFee,
            $this->deliveryFees->sellerKeepsFee($data->deliveryType),
        );

        $boughtLineIds = array_map(fn (PricedLine $line): int => $line->cartLineId, $priced->availableLines());

        return DB::transaction(function () use ($cart, $data, $lines, $totals, $delivery, $seller, $coupon, $boughtLineIds): Order {
            $order = Order::query()->create([
                'order_number' => $this->orderNumber(),
                'checkout_reference' => $data->checkoutReference,
                'customer_id' => $cart->customer_id,
                'seller_id' => $cart->seller_id,
                'delivery_type' => $data->deliveryType->value,
                ...$totals->toAttributes(),
                ...($delivery?->toAttributes() ?? []),
                'seller_gstin' => $seller->gstin ?: null,
                'gst_supply' => $this->gstSupply->for($seller, $delivery?->pincode),
                ...($coupon?->toOrderAttributes() ?? []),
            ]);

            foreach ($lines as $line) {
                $order->lines()->create($line->toAttributes());
            }

            // Locks the coupon and takes one use; over the limit rolls back.
            $this->basketCoupon->redeem($order, $coupon);

            // Locks and takes the counts; not enough left rolls the order back.
            $this->deductStock->handle($order);

            // The ticked lines have become the order. Leaving them would let the
            // same items be placed twice; the unticked ones stay for later.
            $this->removeBought->handle($cart, $boughtLineIds, $coupon !== null);

            // Requirement 7.1: an online order waits at pending_payment until the
            // one customer payment is captured (ConfirmCheckoutPaymentAction);
            // unpaid after 30 minutes it is cancelled (answer 7).
            if ($data->isOnline()) {
                return $order->refresh()->load('lines');
            }

            // Requirement 7.2: COD is collected after delivery; the row records
            // what is owed and is marked paid when the order is delivered.
            Payment::query()->create([
                'order_id' => $order->id,
                'gateway' => Payment::COD,
                'amount_paise' => (int) $order->grand_total_paise,
            ]);

            return $this->markPlaced->handle($order->refresh())->load('lines');
        });
    }

    /** @throws CheckoutBlockedException */
    private function assertStoreCanTake(Seller $seller, PlaceOrderData $data): void
    {
        if (! $seller->offers($data->deliveryType)) {
            throw CheckoutBlockedException::deliveryNotOffered($seller->store_name);
        }

        // One call covers approval, suspension and the shutter: a store that is
        // not open right now cannot be given an order to prepare.
        if (! $seller->isOpenNow()
            || ! app(KycRequirement::class)->allowsSelling($seller)
            || ! app(SubscriptionGate::class)->allowsSelling((int) $seller->id)) {
            throw CheckoutBlockedException::storeNotTrading($seller->store_name);
        }
    }

    /** @throws CheckoutBlockedException */
    private function assertBasketIsBuyable(PricedCart $priced): void
    {
        if ($priced->lines === []) {
            throw CheckoutBlockedException::emptyCart();
        }

        // Only ticked lines are bought; a store with none ticked has no order.
        if ($priced->isEmpty()) {
            throw CheckoutBlockedException::nothingSelected($priced->seller->store_name);
        }

        if ($priced->hasUnavailableLines()) {
            throw CheckoutBlockedException::itemsUnavailable(array_map(
                fn (PricedLine $line): string => $line->item->name,
                $priced->unavailableLines(),
            ));
        }

        // The seller may have lowered a cap after the item went in the basket.
        foreach ($priced->availableLines() as $line) {
            if (OrderQuantityLimit::exceedsSellerCap($line->item, $line->quantity)) {
                throw CheckoutBlockedException::overOrderLimit($line->item->name, OrderQuantityLimit::for($line->item));
            }
        }
    }

    /** @throws CheckoutBlockedException */
    private function assertMinimumMet(PricedCart $priced, string $storeName): void
    {
        if (! $priced->meetsMinimum()) {
            throw CheckoutBlockedException::belowMinimum($priced->minOrder, $priced->shortfall(), $storeName);
        }
    }

    /**
     * The address snapshot, or null for a pickup order.
     *
     * Ownership is re-checked here even though the screen loads the address
     * through AddressRepository: this is the point an address becomes where
     * money and goods go, so it is the point worth being certain at.
     *
     * @throws CheckoutBlockedException
     */
    private function resolveDelivery(Seller $seller, PlaceOrderData $data): ?DeliveryAddressData
    {
        if (! $data->isDelivery()) {
            return null;
        }

        $address = $data->address;

        if ($address === null) {
            throw CheckoutBlockedException::addressRequired();
        }

        if ((int) $address->customer_id !== (int) $data->cart->customer_id) {
            throw CheckoutBlockedException::addressNotYours();
        }

        if (! $this->serviceability->check($seller, $address)) {
            throw CheckoutBlockedException::notServiceable($seller->store_name, (string) $address->pincode);
        }

        return DeliveryAddressData::fromAddress($address);
    }

    /**
     * No slab, no order: without one there is no rate to snapshot, and an
     * order whose commission is unknown is one the payout run cannot settle.
     * It is a platform misconfiguration, so the customer is told the store is
     * not ready rather than being shown the word commission.
     *
     * @throws CheckoutBlockedException
     */
    private function marketplaceCategoryOf(PricedLine $line): ?int
    {
        $category = $line->item->loadMissing('category')->category;

        return $category === null ? null : (int) ($category->parent_id ?? $category->id);
    }

    private function resolveSlab(Seller $seller, ?int $categoryId = null): CommissionSlab
    {
        $slab = $this->sellers->effectiveCommissionSlab($seller, $categoryId);

        if ($slab === null) {
            throw CheckoutBlockedException::storeNotReady($seller->store_name);
        }

        return $slab;
    }

    /**
     * A free order number. OrderNumber has 32^6 combinations per IST day, so
     * the loop is a formality — but the column is unique, and a checkout that
     * 500s on a collision would be a worse formality.
     */
    private function orderNumber(): string
    {
        do {
            $number = OrderNumber::generate();
        } while (Order::query()->where('order_number', $number)->exists());

        return $number;
    }
}
