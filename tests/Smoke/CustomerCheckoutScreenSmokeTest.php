<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Enums\DeliveryType;
use App\Enums\OrderStatus;
use App\Enums\UserRole;
use App\Models\Cart;
use App\Models\Item;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Customer\Checkout\Livewire\CheckoutPage;
use ReflectionClass;
use ReflectionProperty;
use Tests\Smoke\Concerns\BuildsACustomerBasket;
use Tests\TestCase;

/**
 * The /checkout screen: who may reach it, what it shows, and placing an order.
 *
 * CustomerCheckoutSmokeTest already proves PlaceOrderAction and every refusal
 * it can raise; this walks the Livewire component and the real middleware over
 * it. The address form and the fulfilment choice are
 * CustomerCheckoutAddressFormSmokeTest.
 *
 * The first two tests go through the HTTP kernel rather than actingAs() alone,
 * because the account gate writes `url.intended` to the session and a component
 * test would never notice if the session were missing.
 *
 *   php artisan test --filter=CustomerCheckoutScreenSmokeTest
 */
final class CustomerCheckoutScreenSmokeTest extends TestCase
{
    use BuildsACustomerBasket;
    use RefreshDatabase;

    private Item $item;

    protected function setUp(): void
    {
        parent::setUp();

        $this->buildBasketFixture('checkout-screen');

        // ₹200 a kilo; the vertical's floor is ₹99 and delivery is ₹30.
        $this->item = $this->makePublishedItem(price: '200');
    }

    public function test_a_guest_is_sent_to_the_storefront_sign_in_screen(): void
    {
        $this->get(route('customer.checkout'))
            ->assertRedirect(route('customer.login'));

        $this->assertSame(route('customer.checkout'), session('url.intended'));
    }

    public function test_a_seller_account_cannot_reach_the_customer_checkout(): void
    {
        $this->actingAs($this->owner)
            ->get(route('customer.checkout'))
            ->assertRedirect(route('customer.login'));

        $this->assertGuest();
    }

    public function test_the_screen_loads_with_the_basket_and_the_default_address(): void
    {
        $this->addToBasket($this->item, 2);
        $this->makeAddress();

        $this->actingAs($this->customer)
            ->get(route('customer.checkout'))
            ->assertOk()
            ->assertSee('Complete your order')
            ->assertSee('Family pack')
            ->assertSee('Home')
            ->assertSee('14 Market Lane, Pune, 411001')
            ->assertSee('400.00')   // items
            ->assertSee('30.00')    // delivery
            ->assertSee('430.00');  // payable
    }

    public function test_an_empty_basket_offers_nothing_to_place(): void
    {
        $this->actingAs($this->customer)
            ->get(route('customer.checkout'))
            ->assertOk()
            ->assertSee('There is nothing to check out')
            ->assertDontSee('Place order');
    }

    /** Another customer's basket id in the URL is a 404, never a page. */
    public function test_a_basket_that_is_not_mine_is_a_404(): void
    {
        $theirs = $this->addToBasket($this->item, 1, $this->stranger('basket'));

        $this->actingAs($this->customer)
            ->get(route('customer.checkout', ['basket' => $theirs->id]))
            ->assertNotFound();
    }

    public function test_another_customers_address_cannot_be_delivered_to(): void
    {
        $this->addToBasket($this->item, 2);
        $mine = $this->makeAddress();
        $theirs = $this->makeAddress(['label' => 'Theirs'], $this->stranger('address'));

        $screen = Livewire::actingAs($this->customer)->test(CheckoutPage::class);

        // Their own default is preselected and the stranger's row is not even
        // on the page, let alone choosable.
        $screen->assertSet('addressId', (int) $mine->id)->assertDontSee('Theirs');

        $screen->call('chooseAddress', $theirs->id)->assertStatus(404);

        $this->assertSame(0, Order::query()->count());
    }

    public function test_placing_the_order_writes_it_and_goes_to_the_confirmation(): void
    {
        $this->addToBasket($this->item, 2);
        $address = $this->makeAddress();

        $screen = Livewire::actingAs($this->customer)
            ->test(CheckoutPage::class)
            ->call('chooseAddress', $address->id)
            ->call('placeOrder');

        $order = Order::query()->sole();

        $screen->assertRedirect(route('customer.order.confirmation', ['id' => $order->id]));

        $this->assertSame(OrderStatus::PendingPayment, $order->status);
        $this->assertSame(DeliveryType::Seller, $order->delivery_type);
        $this->assertSame(43000, $order->grand_total_paise);
        $this->assertSame('14 Market Lane', $order->delivery_address_line);
        $this->assertSame((int) $this->customer->id, (int) $order->customer_id);
        $this->assertSame(0, Cart::query()->count());
    }

    /**
     * The screen quotes; PlaceOrderAction charges. A price that moved while the
     * page sat open is the price on the order, and there is no total property
     * on the component for a tampered request to post in the first place.
     */
    public function test_the_grand_total_is_recomputed_when_the_order_is_placed(): void
    {
        $this->addToBasket($this->item, 2);
        $address = $this->makeAddress();

        $screen = Livewire::actingAs($this->customer)
            ->test(CheckoutPage::class)
            ->call('chooseAddress', $address->id)
            ->assertSee('430.00');

        $this->item->update(['price_paise' => 30000]);

        $screen->call('placeOrder');

        $order = Order::query()->sole();

        $this->assertSame(60000, $order->items_total_paise);
        $this->assertSame(63000, $order->grand_total_paise);

        foreach ($this->publicPropertyNames() as $name) {
            $this->assertDoesNotMatchRegularExpression(
                '/total|price|paise|amount|fee|discount/i',
                $name,
                "checkout must hold no money property — found {$name}",
            );
        }
    }

    public function test_a_refusal_from_the_domain_is_shown_and_writes_nothing(): void
    {
        $this->addToBasket($this->item, 2);
        $address = $this->makeAddress();

        $screen = Livewire::actingAs($this->customer)
            ->test(CheckoutPage::class)
            ->call('chooseAddress', $address->id);

        $this->store->update(['is_open' => false]);

        $screen->call('placeOrder')->assertSee('closed right now');

        $this->assertSame(0, Order::query()->count());
        $this->assertSame(1, Cart::query()->count());
    }

    public function test_delivery_with_no_address_chosen_is_refused_and_scrolled_to(): void
    {
        $this->addToBasket($this->item, 2);

        Livewire::actingAs($this->customer)
            ->test(CheckoutPage::class)
            ->call('placeOrder')
            ->assertSee('Choose a delivery address before placing the order.')
            ->assertDispatched('crud-focus-invalid', field: 'addressId');

        $this->assertSame(0, Order::query()->count());
    }

    private function stranger(string $suffix): User
    {
        return User::query()->create([
            'name' => 'Stranger',
            'email' => "checkout-screen-stranger-{$suffix}@zooneone.test",
            'password' => 'password',
            'role' => UserRole::Customer->value,
            'is_active' => true,
        ]);
    }

    /** @return list<string> */
    private function publicPropertyNames(): array
    {
        return array_map(
            fn (ReflectionProperty $property): string => $property->getName(),
            (new ReflectionClass(CheckoutPage::class))->getProperties(ReflectionProperty::IS_PUBLIC),
        );
    }
}
