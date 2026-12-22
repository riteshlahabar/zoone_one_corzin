<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Actions\Coupon\ApplyCouponAction;
use App\Actions\Payment\StartCheckoutPaymentAction;
use App\Enums\OrderStatus;
use App\Enums\UserRole;
use App\Models\Cart;
use App\Models\Item;
use App\Models\Order;
use App\Models\User;
use App\Payment\Contracts\PaymentGateway;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Customer\Checkout\Livewire\CheckoutPage;
use Modules\Customer\Shell\PendingCoupon;
use Tests\Smoke\Concerns\BuildsACustomerBasket;
use Tests\Smoke\Concerns\MakesCoupons;
use Tests\TestCase;

/**
 * The coupon box on /checkout: the cart's box, so "Buy Now" customers can use
 * a code too. Covers the totals, the reasons, ownership, a coupon that leaves
 * nothing to pay online, and a coupon changed after the order was placed.
 *
 *   php artisan test --filter=CheckoutCouponSmokeTest
 */
final class CheckoutCouponSmokeTest extends TestCase
{
    use BuildsACustomerBasket;
    use MakesCoupons;
    use RefreshDatabase;

    private Item $item;

    protected function setUp(): void
    {
        parent::setUp();

        $this->buildBasketFixture('checkout-coupon');
        // ₹200 each, ₹30 delivery.
        $this->item = $this->makePublishedItem(price: '200');
    }

    public function test_a_code_is_applied_removed_and_the_totals_follow(): void
    {
        $this->makeCoupon();
        $cart = $this->addToBasket($this->item, 2);

        $screen = Livewire::actingAs($this->customer)->test(CheckoutPage::class)
            ->assertSee('Coupon code')->assertSee('Available offers')->assertSee('₹430.00')
            ->set("couponCodes.{$cart->id}", ' save10 ')
            ->call('applyCoupon', $cart->id)
            ->assertHasNoErrors()
            ->assertSee('You save ₹40.00')->assertSee('₹390.00')
            ->assertDispatched('cart-notify');

        $this->assertNotNull($cart->refresh()->coupon_id);

        $screen->call('removeCoupon', $cart->id)->assertDontSee('You save')->assertSee('₹430.00');
        $this->assertNull($cart->refresh()->coupon_id);

        $screen->call('applyOffer', $cart->id, 'SAVE10')->assertSee('You save ₹40.00');
    }

    public function test_a_bad_code_shows_its_reason_under_the_box(): void
    {
        $this->makeCoupon(['min_order_rupees' => '999']);
        $cart = $this->addToBasket($this->item, 1);
        $field = "couponCodes.{$cart->id}";

        Livewire::actingAs($this->customer)->test(CheckoutPage::class)
            ->call('applyCoupon', $cart->id)
            ->assertHasErrors([$field])->assertSee('Enter a coupon code, or apply')
            ->assertDispatched('crud-focus-invalid', field: $field)
            ->set($field, 'a b!')->call('applyCoupon', $cart->id)
            ->assertSee('Coupon codes are 4 to 20 letters and digits')
            ->set($field, ['x'])->call('applyCoupon', $cart->id)->assertHasErrors([$field])
            ->set($field, 'WRONG999')->call('applyCoupon', $cart->id)
            ->assertSee('This code is not valid at')
            ->set($field, 'SAVE10')->call('applyCoupon', $cart->id)
            ->assertHasErrors([$field]);

        $this->assertNull($cart->refresh()->coupon_id);
    }

    public function test_a_typed_code_that_was_never_applied_stops_the_order(): void
    {
        $this->makeCoupon();
        // An address, so that clearing the code is all the order then waits on.
        $this->makeAddress();
        $cart = $this->addToBasket($this->item, 1);
        $field = "couponCodes.{$cart->id}";

        $screen = Livewire::actingAs($this->customer)->test(CheckoutPage::class)
            ->set($field, 'SAVE10')->call('placeOrder')
            ->assertHasErrors([$field])
            ->assertSee('Press Apply to use this code, or clear it to continue.')
            ->assertDispatched('crud-focus-invalid', field: $field);

        $this->assertSame(0, Order::query()->count());

        $screen->set($field, ' ')->call('placeOrder')->assertHasNoErrors();
        $this->assertSame(1, Order::query()->count());
    }

    public function test_another_customers_basket_cannot_be_given_or_lose_a_coupon(): void
    {
        $coupon = $this->makeCoupon();
        $stranger = User::query()->create([
            'name' => 'Stranger', 'email' => 'checkout-coupon-stranger@zooneone.test', 'password' => 'password',
            'role' => UserRole::Customer, 'is_active' => true,
        ]);
        $theirs = $this->addToBasket($this->item, 1, $stranger);
        $this->addToBasket($this->item, 1);

        $screen = Livewire::actingAs($this->customer)->test(CheckoutPage::class)
            ->call('applyOffer', $theirs->id, 'SAVE10')
            ->assertSee('already been ordered or emptied');
        $this->assertNull($theirs->refresh()->coupon_id);

        app(ApplyCouponAction::class)->handle($theirs, 'SAVE10');
        $screen->call('removeCoupon', $theirs->id);
        $this->assertSame((int) $coupon->id, (int) $theirs->refresh()->coupon_id);
    }

    public function test_a_coupon_that_stopped_applying_blocks_until_removed_here(): void
    {
        $coupon = $this->makeCoupon();
        $cart = $this->addToBasket($this->item, 2);
        $this->makeAddress();
        app(ApplyCouponAction::class)->handle($cart, 'SAVE10');
        $screen = Livewire::actingAs($this->customer)->test(CheckoutPage::class)->assertSee('You save');

        $coupon->forceFill(['ends_at' => now()->subMinute()])->save();

        $screen->call('placeOrder')
            ->assertSee('Remove the coupon to order without it.')
            ->assertSee('Remove it above to order without it.')
            ->assertDontSee('Remove it in your');
        $this->assertSame(0, Order::query()->count());

        $screen->call('removeCoupon', $cart->id)->assertSet('blocked', null)->call('placeOrder');
        $this->assertSame(43000, (int) Order::query()->sole()->grand_total_paise);
    }

    public function test_a_code_from_a_store_link_is_applied_on_checkout(): void
    {
        $this->makeCoupon();
        $cart = $this->addToBasket($this->item, 2);
        app(PendingCoupon::class)->remember((int) $this->store->id, 'SAVE10');

        Livewire::actingAs($this->customer)->test(CheckoutPage::class)->assertSee('You save ₹40.00');
        $this->assertNotNull($cart->refresh()->coupon_id);
    }

    /** The order keeps its snapshot, and the payment asks for exactly that. */
    public function test_a_stale_checkout_cannot_change_a_coupon_after_payment_started(): void
    {
        $this->useSimulatedGateway();
        $this->makeCoupon();
        $cart = $this->addToBasket($this->item, 2);
        $this->makeAddress();
        app(ApplyCouponAction::class)->handle($cart, 'SAVE10');

        $stale = Livewire::actingAs($this->customer)->test(CheckoutPage::class);
        Livewire::actingAs($this->customer)->test(CheckoutPage::class)
            ->assertSee('Continue to payment')
            ->call('placeOrder');

        $order = Order::query()->sole();
        $payment = app(StartCheckoutPaymentAction::class)
            ->forOrders((string) $order->checkout_reference, (int) $this->customer->id)->sole();

        $stale->call('removeCoupon', $cart->id)->assertSee('already been ordered or emptied');

        $this->assertSame(OrderStatus::PendingPayment, $order->refresh()->status);
        $this->assertSame(39000, (int) $order->grand_total_paise);
        $this->assertSame(39000, (int) $payment->amount_paise);
        $this->assertSame(0, Cart::query()->count());
    }

    /** Razorpay takes no order under ₹1, so a fully discounted pickup goes as COD. */
    public function test_a_coupon_covering_everything_is_not_sent_to_online_payment(): void
    {
        $this->useSimulatedGateway();
        $this->store->update(['delivery_type' => 'pickup']);
        $this->makeCoupon(['type' => 'flat', 'percent_off' => null, 'max_discount_rupees' => null, 'flat_off_rupees' => '500']);
        $cart = $this->addToBasket($this->item, 1);

        Livewire::actingAs($this->customer)->test(CheckoutPage::class)
            ->assertSee('Pay online')
            ->call('applyOffer', $cart->id, 'SAVE10')
            ->assertDontSee('Pay online')->assertSee('there is nothing to pay')
            ->call('placeOrder');

        $order = Order::query()->sole();
        $this->assertSame(0, (int) $order->grand_total_paise);
        $this->assertSame(OrderStatus::Placed, $order->status);
    }

    private function useSimulatedGateway(): void
    {
        config(['payment.driver' => 'simulated']);
        $this->app->forgetInstance(PaymentGateway::class);
    }
}
