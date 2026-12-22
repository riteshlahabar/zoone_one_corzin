<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Actions\Cart\SelectCartLinesAction;
use App\Actions\Catalog\Data\ItemData;
use App\Actions\Catalog\UpsertItemAction;
use App\Actions\Coupon\ApplyCouponAction;
use App\Actions\Payment\CancelUnpaidAction;
use App\Actions\Payment\StartCheckoutPaymentAction;
use App\Actions\Seller\ApproveSellerAction;
use App\Enums\DeliveryType;
use App\Enums\OrderStatus;
use App\Enums\UserRole;
use App\Models\Cart;
use App\Models\CartLine;
use App\Models\Item;
use App\Models\Order;
use App\Models\Seller;
use App\Models\User;
use App\Payment\Contracts\PaymentGateway;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use Modules\Customer\Checkout\Livewire\CheckoutPage;
use Tests\Smoke\Concerns\BuildsACustomerBasket;
use Tests\Smoke\Concerns\MakesCoupons;
use Tests\TestCase;

/**
 * Checking out only the ticked products: one order per store that has any,
 * the unticked lines left in the cart, and every way a stale or tampered
 * page is refused instead of ordering something the customer did not tick.
 *
 *   php artisan test --filter=CheckoutSelectionSmokeTest
 */
final class CheckoutSelectionSmokeTest extends TestCase
{
    use BuildsACustomerBasket;
    use MakesCoupons;
    use RefreshDatabase;

    private Item $item;

    private Item $rice;

    protected function setUp(): void
    {
        parent::setUp();

        $this->buildBasketFixture('checkout-select');

        // ₹200 and ₹100 at Smoke Kitchen, which charges ₹30 to deliver.
        $this->item = $this->makePublishedItem(price: '200');
        $this->rice = $this->makePublishedItem('Rice bag', '100');
        $this->makeAddress();
    }

    public function test_only_ticked_lines_are_ordered_and_the_rest_stay(): void
    {
        $cart = $this->addToBasket($this->item, 2);
        $this->addToBasket($this->rice, 1);
        $this->untick($this->rice);

        Livewire::actingAs($this->customer)->test(CheckoutPage::class)
            ->assertDontSee('Rice bag')
            ->assertSee('₹430.00')
            ->call('placeOrder');

        $order = Order::query()->sole();
        $this->assertSame(43000, (int) $order->grand_total_paise);
        $this->assertSame(['Family pack'], $order->lines()->pluck('item_name')->all());

        $left = CartLine::query()->sole();
        $this->assertSame((int) $this->rice->id, (int) $left->item_id);
        $this->assertFalse($left->selected);
        $this->assertTrue(Cart::query()->whereKey($cart->id)->exists(), 'The basket stays for the unticked line.');
    }

    public function test_a_store_with_nothing_ticked_gets_no_order(): void
    {
        $other = $this->secondStore();
        $this->addToBasket($this->item, 1);
        $this->addToBasket($this->rice, 1);
        $tea = $this->addToBasket($this->publishedItemOf($other, 'Masala tea', '150'), 1);
        $this->untick($this->rice);
        app(SelectCartLinesAction::class)->basket($tea, false);

        Livewire::actingAs($this->customer)->test(CheckoutPage::class)
            ->assertDontSee('Second Store')
            ->assertSee('Place order')
            ->call('placeOrder');

        $order = Order::query()->sole();
        $this->assertSame((int) $this->store->id, (int) $order->seller_id);
        $this->assertSame(23000, (int) $order->grand_total_paise);
        $this->assertSame(2, CartLine::query()->count(), 'Rice and the tea stay in the cart.');
    }

    public function test_ticked_lines_from_two_stores_make_two_orders(): void
    {
        $other = $this->secondStore();
        $teaItem = $this->publishedItemOf($other, 'Masala tea', '150');
        $this->addToBasket($this->item, 1);
        $this->addToBasket($this->rice, 1);
        $this->addToBasket($teaItem, 1);
        $this->addToBasket($this->publishedItemOf($other, 'Coffee', '120'), 1);
        $this->untick($this->rice);
        $this->untick($teaItem);

        Livewire::actingAs($this->customer)->test(CheckoutPage::class)
            ->assertSee('Place 2 orders')
            ->call('placeOrder')
            ->assertRedirect(route('customer.orders'));

        // ₹200 + ₹30, and ₹120 + ₹20: each store's ticked lines and fee.
        $this->assertSame([23000, 14000], Order::query()->orderBy('seller_id')->get()->pluck('grand_total_paise')->all());
        $this->assertEqualsCanonicalizing(
            [(int) $this->rice->id, (int) $teaItem->id],
            CartLine::query()->pluck('item_id')->map(fn ($id): int => (int) $id)->all(),
        );
    }

    public function test_nothing_ticked_is_refused(): void
    {
        $cart = $this->addToBasket($this->item, 1);
        app(SelectCartLinesAction::class)->basket($cart, false);

        Livewire::actingAs($this->customer)->test(CheckoutPage::class)
            ->assertSee('Nothing is ticked in your cart')
            ->call('placeOrder')
            ->assertSee('Nothing is ticked in your cart');

        $this->assertSame(0, Order::query()->count());
        $this->assertSame(1, CartLine::query()->count());
    }

    /** A tick changed in another tab after the page was drawn is not ordered silently. */
    public function test_a_selection_changed_after_the_page_opened_is_refused_once(): void
    {
        $this->addToBasket($this->item, 1);
        $this->addToBasket($this->rice, 1);

        $screen = Livewire::actingAs($this->customer)->test(CheckoutPage::class)->assertSee('Rice bag');

        $this->untick($this->rice);

        $screen->call('placeOrder')
            ->assertSee('Your cart changed since this page opened')
            ->assertDontSee('Rice bag');
        $this->assertSame(0, Order::query()->count());

        // The page now shows the new ticks, so the next press orders them.
        $screen->call('placeOrder');
        $this->assertSame(23000, (int) Order::query()->sole()->grand_total_paise);
        $this->assertSame(1, CartLine::query()->count());
    }

    public function test_the_shown_selection_cannot_be_posted_by_the_browser(): void
    {
        $this->addToBasket($this->item, 1);

        $this->expectException(CannotUpdateLockedPropertyException::class);

        Livewire::actingAs($this->customer)->test(CheckoutPage::class)
            ->set('shownSelection', 'forged');
    }

    /** A store's coupon waits with its basket when nothing there is ticked. */
    public function test_a_coupon_on_a_store_with_nothing_ticked_is_not_used(): void
    {
        $this->makeCoupon(['min_order_rupees' => '']);
        $other = $this->secondStore();
        $cart = $this->addToBasket($this->item, 2);
        app(ApplyCouponAction::class)->handle($cart, 'SAVE10');
        app(SelectCartLinesAction::class)->basket($cart, false);
        $this->addToBasket($this->publishedItemOf($other, 'Masala tea', '150'), 1);

        Livewire::actingAs($this->customer)->test(CheckoutPage::class)
            ->assertDontSee('SAVE10')
            ->assertSee('₹170.00')
            ->call('placeOrder');

        $order = Order::query()->sole();
        $this->assertSame((int) $other->id, (int) $order->seller_id);
        $this->assertSame(0, (int) $order->discount_paise);
        $this->assertNotNull($cart->refresh()->coupon_id, 'The coupon stays on the unticked basket.');
    }

    /** A coupon used on part of a basket is taken off what is left. */
    public function test_a_coupon_used_on_a_part_order_leaves_the_rest_without_it(): void
    {
        $this->makeCoupon();
        $cart = $this->addToBasket($this->item, 2);
        $this->addToBasket($this->rice, 1);
        app(ApplyCouponAction::class)->handle($cart, 'SAVE10');
        $this->untick($this->rice);

        Livewire::actingAs($this->customer)->test(CheckoutPage::class)
            ->assertSee('You save ₹40.00')
            ->call('placeOrder');

        $this->assertSame(39000, (int) Order::query()->sole()->grand_total_paise);
        $this->assertNull($cart->refresh()->coupon_id);
        $this->assertSame(1, CartLine::query()->count());
    }

    /** Online: the bought lines leave at placement; a failed payment does not bring back or take the rest. */
    public function test_online_payment_keeps_the_unticked_lines(): void
    {
        config(['payment.driver' => 'simulated']);
        $this->app->forgetInstance(PaymentGateway::class);
        $this->addToBasket($this->item, 1);
        $this->addToBasket($this->rice, 1);
        $this->untick($this->rice);

        Livewire::actingAs($this->customer)->test(CheckoutPage::class)
            ->assertSee('Continue to payment')
            ->call('placeOrder');

        $order = Order::query()->sole();
        app(StartCheckoutPaymentAction::class)->forOrders((string) $order->checkout_reference, (int) $this->customer->id);
        $this->assertSame(OrderStatus::PendingPayment, $order->refresh()->status);
        $this->assertSame((int) $this->rice->id, (int) CartLine::query()->sole()->item_id);

        $this->travel(31)->minutes();
        app(CancelUnpaidAction::class)->run();

        $this->assertSame(OrderStatus::Cancelled, $order->refresh()->status);
        $this->assertSame((int) $this->rice->id, (int) CartLine::query()->sole()->item_id);
    }

    private function untick(Item $item): void
    {
        app(SelectCartLinesAction::class)->line(CartLine::query()->where('item_id', $item->id)->sole(), false);
    }

    private function secondStore(): Seller
    {
        $owner = User::query()->create([
            'name' => 'Second Owner', 'email' => 'select-second-owner@zooneone.test', 'password' => 'password',
            'role' => UserRole::Seller, 'is_active' => true,
        ]);
        $store = Seller::query()->create([
            'user_id' => $owner->id, 'category_id' => $this->marketplaceCategory->id,
            'store_name' => 'Second Store', 'slug' => 'second-store', 'phone' => '9900110088',
            'address_line' => '3 Test Road', 'city' => 'Pune', 'state' => 'Maharashtra', 'pincode' => '411001',
            'lat' => '18.5204303', 'lng' => '73.8567437', 'zone_radius_km' => '5.00',
            'delivery_type' => DeliveryType::Seller->value, 'min_order_paise' => 0, 'delivery_fee_paise' => 2000,
        ]);
        $this->giveVerifiedKyc($store);
        app(ApproveSellerAction::class)->handle($store, $this->marketplaceAdmin);
        $store->refresh()->forceFill(['is_published' => true])->save();
        $this->openAllDay($store->refresh());

        return $store->refresh();
    }

    private function publishedItemOf(Seller $store, string $name, string $price): Item
    {
        $item = app(UpsertItemAction::class)->handle(ItemData::fromArray([
            'seller_id' => $store->id, 'category_id' => $this->category->id, 'name' => $name,
            'unit_label' => '1 cup', 'price_rupees' => $price, 'stock_qty' => '50',
        ]));

        return $this->approveProduct($item);
    }
}
