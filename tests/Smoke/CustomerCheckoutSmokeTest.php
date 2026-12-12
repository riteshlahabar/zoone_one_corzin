<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Actions\Catalog\Data\ItemData;
use App\Actions\Catalog\PublishOwnItemAction;
use App\Actions\Catalog\UpsertItemAction;
use App\Actions\Order\Data\PlaceOrderData;
use App\Actions\Order\PlaceOrderAction;
use App\Actions\Seller\SetSellerCommissionAction;
use App\Enums\DeliveryType;
use App\Enums\OrderStatus;
use App\Enums\UserRole;
use App\Exceptions\CheckoutBlockedException;
use App\Models\Cart;
use App\Models\CartLine;
use App\Models\Category;
use App\Models\CommissionSlab;
use App\Models\Item;
use App\Models\Order;
use App\Models\User;
use App\Repositories\Contracts\OrderRepositoryContract;
use App\Repositories\Contracts\SellerRepositoryContract;
use App\Support\IstDate;
use App\Support\Money;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Smoke\Concerns\BuildsACustomerBasket;
use Tests\TestCase;

/**
 * Checkout: a basket becoming one placed order in the seller's Incoming queue,
 * and every reason it is refused instead.
 *
 * Payment is offline for now (decision 05-12), so PlaceOrderAction hands the
 * order to MarkOrderPlacedAction itself — no payment step, no admin step.
 *
 *   php artisan test --testsuite=Smoke
 */
final class CustomerCheckoutSmokeTest extends TestCase
{
    use BuildsACustomerBasket;
    use RefreshDatabase;

    private Item $item;

    protected function setUp(): void
    {
        parent::setUp();

        $this->buildBasketFixture('checkout');

        // 200 rupees a kilo, against the vertical's 1000 bps slab.
        $this->item = $this->makePublishedItem(price: '200');
    }

    public function test_a_basket_becomes_one_placed_order(): void
    {
        $cart = $this->addToBasket($this->item, 2);

        $order = app(PlaceOrderAction::class)->handle(
            PlaceOrderData::delivery($cart, $this->makeAddress()),
        );

        $this->assertSame(OrderStatus::Placed, $order->status);
        $this->assertNotNull($order->placed_at);
        $this->assertSame(DeliveryType::Seller, $order->delivery_type);
        $this->assertStringStartsWith('ZO-', $order->order_number);
        $this->assertSame((int) $this->customer->id, (int) $order->customer_id);
        $this->assertSame((int) $this->store->id, (int) $order->seller_id);
    }

    public function test_the_totals_follow_the_payout_rule(): void
    {
        $cart = $this->addToBasket($this->item, 2);

        $order = app(PlaceOrderAction::class)->handle(
            PlaceOrderData::delivery($cart, $this->makeAddress()),
        );

        $this->assertSame(40000, $order->items_total_paise);
        $this->assertSame(3000, $order->delivery_fee_paise);
        $this->assertSame(43000, $order->grand_total_paise);
        $this->assertSame(4000, $order->commission_total_paise);

        // Goods less commission, plus the fee the store earned by driving it.
        $this->assertSame(39000, $order->seller_payout_paise);
    }

    public function test_each_line_carries_the_slab_that_was_live(): void
    {
        $second = $this->makePublishedItem('Half pack', '120');

        $cart = $this->addToBasket($this->item, 1);
        $this->addToBasket($second, 2);

        $order = app(PlaceOrderAction::class)->handle(
            PlaceOrderData::delivery($cart->refresh(), $this->makeAddress()),
        );

        $this->assertCount(2, $order->lines);

        $line = $order->lines->firstWhere('item_id', $this->item->id);

        $this->assertSame('Family pack', $line->item_name);
        $this->assertSame(20000, $line->unit_price_paise);
        $this->assertSame(20000, $line->line_total_paise);
        $this->assertSame((int) $this->slab->id, (int) $line->commission_slab_id);
        $this->assertSame(1000, $line->commission_rate_bps);
        $this->assertSame(2000, $line->commission_paise);
    }

    /** Points 76–78: each line pays its own marketplace category's commission; a store override beats it. */
    public function test_commission_is_worked_out_per_line_by_marketplace_category(): void
    {
        $electronics = Category::query()->create([
            'business_type' => $this->marketplaceCategory->business_type?->value,
            'name' => 'Electronics', 'slug' => 'electronics', 'sort_order' => 9, 'is_active' => true,
        ]);
        $phones = Category::query()->create([
            'parent_id' => $electronics->id, 'name' => 'Phones', 'slug' => 'phones', 'sort_order' => 1, 'is_active' => true,
        ]);
        $this->store->extraCategories()->attach($electronics->id);
        $categorySlab = CommissionSlab::query()->create([
            'name' => 'Electronics 5%', 'business_type' => $electronics->business_type?->value, 'category_id' => $electronics->id,
            'rate_bps' => 500, 'effective_from' => IstDate::today(), 'is_active' => true,
        ]);

        $phone = app(UpsertItemAction::class)->handle(ItemData::fromArray([
            'seller_id' => $this->store->id, 'category_id' => $phones->id, 'name' => 'Phone', 'unit_label' => '1 pc', 'price_rupees' => '100',
        ]));
        $phone = app(PublishOwnItemAction::class)->handle($phone, $this->marketplaceAdmin);

        $sellers = app(SellerRepositoryContract::class);
        $this->assertSame('Category commission', $sellers->commissionWithSource($this->store->refresh(), $electronics->id)['source']);

        $cart = $this->addToBasket($this->item, 1);
        $this->addToBasket($phone, 1);
        $order = app(PlaceOrderAction::class)->handle(PlaceOrderData::delivery($cart->refresh(), $this->makeAddress()));

        $this->assertSame(1000, (int) $order->lines->firstWhere('item_id', $this->item->id)->commission_rate_bps);
        $phoneLine = $order->lines->firstWhere('item_id', $phone->id);
        $this->assertSame((int) $categorySlab->id, (int) $phoneLine->commission_slab_id);
        $this->assertSame(500, (int) $phoneLine->commission_paise);

        // A store's own override comes first, for every category.
        app(SetSellerCommissionAction::class)->handle($this->store, 1500, Money::zero(), IstDate::today(), $this->marketplaceAdmin);
        $this->assertSame('Store override', $sellers->commissionWithSource($this->store, $electronics->id)['source']);
    }

    public function test_the_address_is_copied_and_survives_the_address_being_deleted(): void
    {
        $cart = $this->addToBasket($this->item, 1);
        $address = $this->makeAddress();

        $order = app(PlaceOrderAction::class)->handle(PlaceOrderData::delivery($cart, $address));

        $address->delete();

        $order->refresh();

        $this->assertSame('Smoke Customer', $order->delivery_name);
        $this->assertSame('14 Market Lane', $order->delivery_address_line);
        $this->assertSame('411001', $order->delivery_pincode);
        $this->assertSame('14 Market Lane, Pune, 411001', $order->deliveryAddress());
    }

    public function test_placing_empties_the_basket(): void
    {
        $cart = $this->addToBasket($this->item, 1);

        app(PlaceOrderAction::class)->handle(PlaceOrderData::delivery($cart, $this->makeAddress()));

        $this->assertSame(0, Cart::query()->count());
        $this->assertSame(0, CartLine::query()->count());
    }

    /** Decision 05-12: no payment step and no admin step between the two. */
    public function test_a_placed_order_lands_in_the_sellers_incoming_queue_at_once(): void
    {
        $cart = $this->addToBasket($this->item, 1);

        $order = app(PlaceOrderAction::class)->handle(
            PlaceOrderData::delivery($cart, $this->makeAddress()),
        );

        $orders = app(OrderRepositoryContract::class);
        $sellerId = (int) $this->store->id;

        $this->assertSame(1, $orders->awaitingSellerCount($sellerId));
        $this->assertSame(
            [(int) $order->id],
            $orders->incomingQuery($sellerId)->pluck('id')->map(fn ($id): int => (int) $id)->all(),
        );
    }

    public function test_an_empty_basket_is_refused(): void
    {
        $cart = Cart::query()->create([
            'customer_id' => $this->customer->id,
            'seller_id' => $this->store->id,
        ]);

        $this->expectException(CheckoutBlockedException::class);
        $this->expectExceptionMessage('Your basket is empty.');

        app(PlaceOrderAction::class)->handle(PlaceOrderData::delivery($cart, $this->makeAddress()));
    }

    public function test_a_basket_under_the_stores_floor_is_refused(): void
    {
        $cheap = $this->makePublishedItem('Single cup', '40');
        $cart = $this->addToBasket($cheap, 1);

        $this->expectException(CheckoutBlockedException::class);
        $this->expectExceptionMessage('minimum order');

        app(PlaceOrderAction::class)->handle(PlaceOrderData::delivery($cart, $this->makeAddress()));
    }

    public function test_an_item_that_went_out_of_stock_blocks_the_order(): void
    {
        $cart = $this->addToBasket($this->item, 2);

        $this->item->update(['is_in_stock' => false]);

        $this->expectException(CheckoutBlockedException::class);
        $this->expectExceptionMessage('Family pack');

        app(PlaceOrderAction::class)->handle(
            PlaceOrderData::delivery($cart->refresh(), $this->makeAddress()),
        );
    }

    public function test_a_closed_store_is_refused(): void
    {
        $cart = $this->addToBasket($this->item, 2);
        $address = $this->makeAddress();

        $this->store->update(['is_open' => false]);

        $this->expectException(CheckoutBlockedException::class);
        $this->expectExceptionMessage('closed right now');

        app(PlaceOrderAction::class)->handle(PlaceOrderData::delivery($cart->refresh(), $address));
    }

    public function test_pickup_at_a_store_that_only_delivers_is_refused(): void
    {
        $cart = $this->addToBasket($this->item, 2);

        $this->expectException(CheckoutBlockedException::class);
        $this->expectExceptionMessage('does not offer');

        app(PlaceOrderAction::class)->handle(PlaceOrderData::pickup($cart));
    }

    public function test_pickup_is_allowed_where_the_store_offers_it_and_costs_nothing(): void
    {
        $this->store->update(['delivery_type' => DeliveryType::Both->value]);

        $cart = $this->addToBasket($this->item, 2);

        $order = app(PlaceOrderAction::class)->handle(PlaceOrderData::pickup($cart));

        $this->assertSame(DeliveryType::Pickup, $order->delivery_type);
        $this->assertSame(0, $order->delivery_fee_paise);
        $this->assertSame(40000, $order->grand_total_paise);
        $this->assertSame(36000, $order->seller_payout_paise);
        $this->assertNull($order->delivery_address_line);
        $this->assertFalse($order->needsDeliveryAddress());
    }

    public function test_delivery_without_an_address_is_refused(): void
    {
        $cart = $this->addToBasket($this->item, 2);

        $this->expectException(CheckoutBlockedException::class);
        $this->expectExceptionMessage('Choose a delivery address');

        app(PlaceOrderAction::class)->handle(PlaceOrderData::delivery($cart, null));
    }

    public function test_another_customers_address_cannot_be_delivered_to(): void
    {
        $stranger = User::query()->create([
            'name' => 'Stranger',
            'email' => 'checkout-stranger@zooneone.test',
            'password' => 'password',
            'role' => UserRole::Customer->value,
            'is_active' => true,
        ]);

        $cart = $this->addToBasket($this->item, 2);
        $theirs = $this->makeAddress(['label' => 'Theirs'], $stranger);

        $this->expectException(CheckoutBlockedException::class);
        $this->expectExceptionMessage('not in your address book');

        app(PlaceOrderAction::class)->handle(PlaceOrderData::delivery($cart, $theirs));
    }

    public function test_an_address_outside_the_zone_is_refused(): void
    {
        $cart = $this->addToBasket($this->item, 2);

        // Mumbai, about 120 km from the store's 5 km zone.
        $faraway = $this->makeAddress([
            'label' => 'Office',
            'city' => 'Mumbai',
            'pincode' => '400001',
            'lat' => '18.9388000',
            'lng' => '72.8354000',
        ]);

        $this->expectException(CheckoutBlockedException::class);
        $this->expectExceptionMessage('does not deliver to pincode');

        app(PlaceOrderAction::class)->handle(PlaceOrderData::delivery($cart, $faraway));
    }

    public function test_an_address_with_no_pin_falls_back_to_the_pincode(): void
    {
        $cart = $this->addToBasket($this->item, 2);

        $typed = $this->makeAddress(['lat' => '', 'lng' => '']);

        $order = app(PlaceOrderAction::class)->handle(PlaceOrderData::delivery($cart, $typed));

        $this->assertSame('411001', $order->delivery_pincode);
        $this->assertNull($order->delivery_lat);
    }

    public function test_an_unpinned_address_in_another_pincode_is_refused(): void
    {
        $cart = $this->addToBasket($this->item, 2);

        $elsewhere = $this->makeAddress(['pincode' => '411099', 'lat' => '', 'lng' => '']);

        $this->expectException(CheckoutBlockedException::class);
        $this->expectExceptionMessage('does not deliver to pincode');

        app(PlaceOrderAction::class)->handle(PlaceOrderData::delivery($cart, $elsewhere));
    }

    public function test_a_store_with_no_commission_slab_cannot_take_an_order(): void
    {
        $cart = $this->addToBasket($this->item, 2);
        $address = $this->makeAddress();

        // No seller override and no shared slab for any business type: nothing to snapshot.
        CommissionSlab::query()->whereNull('seller_id')->delete();

        $this->expectException(CheckoutBlockedException::class);
        $this->expectExceptionMessage('cannot take orders yet');

        app(PlaceOrderAction::class)->handle(PlaceOrderData::delivery($cart->refresh(), $address));
    }

    public function test_a_refused_checkout_leaves_the_basket_and_writes_no_order(): void
    {
        $cart = $this->addToBasket($this->item, 2);

        try {
            app(PlaceOrderAction::class)->handle(PlaceOrderData::delivery($cart, null));
            $this->fail('Delivery with no address should have been refused.');
        } catch (CheckoutBlockedException) {
            // Expected.
        }

        $this->assertSame(1, Cart::query()->count());
        $this->assertSame(1, CartLine::query()->count());
        $this->assertSame(0, Order::query()->count());
    }

    public function test_a_customer_sees_their_own_orders_and_not_anyone_elses(): void
    {
        $cart = $this->addToBasket($this->item, 1);
        $mine = app(PlaceOrderAction::class)->handle(
            PlaceOrderData::delivery($cart, $this->makeAddress()),
        );

        $stranger = User::query()->create([
            'name' => 'Stranger',
            'email' => 'checkout-history-stranger@zooneone.test',
            'password' => 'password',
            'role' => UserRole::Customer->value,
            'is_active' => true,
        ]);

        $orders = app(OrderRepositoryContract::class);

        $this->assertSame(1, $orders->historyQuery((int) $this->customer->id)->count());
        $this->assertSame(0, $orders->historyQuery((int) $stranger->id)->count());
        $this->assertNotNull($orders->findForCustomer((int) $mine->id, (int) $this->customer->id));
        $this->assertNull($orders->findForCustomer((int) $mine->id, (int) $stranger->id));
    }
}
