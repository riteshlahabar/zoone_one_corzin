<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Enums\UserRole;
use App\Models\Cart;
use App\Models\CartLine;
use App\Models\Item;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Customer\Cart\Livewire\CartPage;
use Modules\Customer\Shell\SignIn\ReturnAfterSignIn;
use ReflectionClass;
use ReflectionProperty;
use Tests\Smoke\Concerns\BuildsACustomerBasket;
use Tests\TestCase;

/**
 * The /cart SCREEN. The basket domain itself is covered by
 * CustomerCartSmokeTest; this file proves the Livewire page on top of it —
 * the account gate, the quantity field, the three Actions and the IDOR edges.
 *
 *   php artisan test --filter=CustomerCartScreenSmokeTest
 */
final class CustomerCartScreenSmokeTest extends TestCase
{
    use BuildsACustomerBasket;
    use RefreshDatabase;

    private Item $item;

    protected function setUp(): void
    {
        parent::setUp();

        $this->buildBasketFixture('cart-screen');

        $this->item = $this->makePublishedItem(price: '200');
    }

    /**
     * A real request, through the whole web group, not just the component.
     * The store, the item, the line total and the CartPricer grand total are
     * all on the page.
     */
    public function test_the_cart_screen_renders_the_signed_in_customers_baskets(): void
    {
        $this->addToBasket($this->item, 2);

        $response = $this->actingAs($this->customer)->get(route('customer.cart'));

        // The page is the shell's, not its own: one header, one footer, one main.
        $html = $response->getContent();
        $this->assertSame(1, substr_count($html, 'id="cartpage"'));
        $this->assertSame(1, substr_count($html, '<header class="header"'));
        $this->assertSame(1, substr_count($html, '<footer class="footer"'));

        $response
            ->assertOk()
            ->assertSee('Shopping Cart')
            ->assertSee($this->store->store_name)
            ->assertSee('Family pack')
            // items 400 + delivery 30 = 430, all from CartPricer.
            ->assertSee('400.00')
            ->assertSee('30.00')
            ->assertSee('430.00');
    }

    /**
     * Deliberately NOT actingAs: the redirect only works because
     * EnsureCustomer can write the return page to a live session, which is the
     * exact thing a route outside the web group cannot do.
     */
    public function test_a_guest_is_sent_to_the_storefront_login_and_the_cart_is_remembered(): void
    {
        $this->get(route('customer.cart'))
            ->assertRedirect(route('customer.login'));

        $this->assertSame(route('customer.cart'), app(ReturnAfterSignIn::class)->take());
    }

    /** A seller account is not a customer account, whatever it is signed in as. */
    public function test_a_non_customer_account_cannot_open_the_cart(): void
    {
        $this->actingAs($this->owner)
            ->get(route('customer.cart'))
            ->assertRedirect(route('customer.login'));

        $this->assertGuest();
    }

    public function test_a_customer_holding_nothing_sees_the_empty_state(): void
    {
        $this->actingAs($this->customer)
            ->get(route('customer.cart'))
            ->assertOk()
            ->assertSee('Your cart is empty')
            ->assertSee('Explore Stores');
    }

    /**
     * The one number the client may send. Anything else — a price, a fee, a
     * line total, a grand total — is simply not a property on the component,
     * so there is nothing to post.
     */
    public function test_quantity_is_the_only_value_the_screen_accepts(): void
    {
        $public = array_map(
            fn (ReflectionProperty $p): string => $p->getName(),
            (new ReflectionClass(CartPage::class))->getProperties(ReflectionProperty::IS_PUBLIC),
        );

        // A coupon code is text, never money; every figure is still server-side.
        $this->assertSame(['quantities', 'couponCodes'], $public);
    }

    public function test_typing_a_quantity_goes_through_the_action_and_reprices(): void
    {
        $line = $this->addToBasket($this->item, 1)->lines->first();

        Livewire::actingAs($this->customer)
            ->test(CartPage::class)
            ->set('quantities.'.$line->id, 3)
            ->assertHasNoErrors()
            ->assertSee('600.00');

        $this->assertSame(3, (int) $line->refresh()->quantity);
    }

    public function test_the_plus_and_minus_buttons_step_the_stored_quantity(): void
    {
        $line = $this->addToBasket($this->item, 2)->lines->first();

        Livewire::actingAs($this->customer)
            ->test(CartPage::class)
            ->call('stepUp', (int) $line->id)
            ->assertHasNoErrors()
            ->call('stepDown', (int) $line->id)
            ->assertHasNoErrors();

        $this->assertSame(2, (int) $line->refresh()->quantity);
    }

    /**
     * Zero is refused by the field, with this field's own message, and the
     * first-invalid-field event chrome.js listens for is dispatched. The stored
     * quantity does not move.
     */
    public function test_zero_is_refused_with_a_field_specific_message(): void
    {
        $line = $this->addToBasket($this->item, 2)->lines->first();
        $field = 'quantities.'.$line->id;

        Livewire::actingAs($this->customer)
            ->test(CartPage::class)
            ->set($field, 0)
            ->assertHasErrors([$field => 'min'])
            ->assertSee('use Remove to take this item out of your cart')
            ->assertDispatched('crud-focus-invalid', field: $field);

        $this->assertSame(2, (int) $line->refresh()->quantity);
    }

    public function test_a_quantity_over_the_ceiling_is_refused(): void
    {
        $line = $this->addToBasket($this->item, 1)->lines->first();
        $field = 'quantities.'.$line->id;

        Livewire::actingAs($this->customer)
            ->test(CartPage::class)
            ->set($field, CartLine::MAX_QUANTITY + 1)
            ->assertHasErrors([$field => 'max'])
            ->assertDispatched('crud-focus-invalid', field: $field);

        $this->assertSame(1, (int) $line->refresh()->quantity);
    }

    public function test_an_empty_quantity_is_refused(): void
    {
        $line = $this->addToBasket($this->item, 1)->lines->first();
        $field = 'quantities.'.$line->id;

        Livewire::actingAs($this->customer)
            ->test(CartPage::class)
            ->set($field, '')
            ->assertHasErrors([$field => 'required']);

        $this->assertSame(1, (int) $line->refresh()->quantity);
    }

    public function test_removing_the_last_line_empties_the_basket_and_toasts(): void
    {
        $line = $this->addToBasket($this->item, 1)->lines->first();

        Livewire::actingAs($this->customer)
            ->test(CartPage::class)
            ->call('removeLine', (int) $line->id)
            ->assertDispatched('cart-notify')
            ->assertSee('Your cart is empty');

        $this->assertSame(0, Cart::query()->count());
        $this->assertSame(0, CartLine::query()->count());
    }

    public function test_clearing_a_basket_removes_the_whole_cart(): void
    {
        $cart = $this->addToBasket($this->item, 2);

        Livewire::actingAs($this->customer)
            ->test(CartPage::class)
            ->call('clearBasket', (int) $cart->id)
            ->assertDispatched('cart-notify');

        $this->assertSame(0, Cart::query()->count());
    }

    /**
     * Another customer's line id and cart id are 404s, not 403s and never a
     * row: the repository joins on customer_id, so there is nothing to find.
     */
    public function test_another_customers_line_and_cart_cannot_be_touched(): void
    {
        $cart = $this->addToBasket($this->item, 2);
        $lineId = (int) $cart->lines->first()->id;

        $stranger = User::query()->create([
            'name' => 'Stranger',
            'email' => 'cart-screen-stranger@zooneone.test',
            'password' => 'password',
            'role' => UserRole::Customer->value,
            'is_active' => true,
        ]);

        // A fresh component per call: a 404 ends that component's lifecycle,
        // so reusing one would be testing the aborted snapshot, not the gate.
        Livewire::actingAs($stranger)->test(CartPage::class)
            ->call('removeLine', $lineId)->assertStatus(404);

        Livewire::actingAs($stranger)->test(CartPage::class)
            ->call('stepUp', $lineId)->assertStatus(404);

        Livewire::actingAs($stranger)->test(CartPage::class)
            ->call('clearBasket', (int) $cart->id)->assertStatus(404);

        $this->assertSame(2, (int) $cart->lines()->first()->quantity);
    }

    /**
     * A line that stopped being buyable stays visible with its reason, is left
     * out of every total, and closes the checkout button. PlaceOrderAction
     * refuses it too — this is the screen refusing it first.
     */
    public function test_an_unavailable_line_is_shown_and_blocks_checkout(): void
    {
        $second = $this->makePublishedItem('Half pack', '120');

        $this->addToBasket($this->item, 1);
        $this->addToBasket($second, 1);

        $this->item->update(['is_in_stock' => false]);

        $this->actingAs($this->customer)
            ->get(route('customer.cart'))
            ->assertOk()
            ->assertSee('Out of stock')
            ->assertSee('Not ready for checkout')
            ->assertDontSee(route('customer.checkout'), false)
            // 120 goods + 30 delivery: the out-of-stock 200 is not charged.
            ->assertSee('150.00');
    }

    public function test_a_basket_under_the_stores_floor_cannot_check_out(): void
    {
        $cheap = $this->makePublishedItem('Single cup', '40');

        $this->addToBasket($cheap, 1);

        $this->actingAs($this->customer)
            ->get(route('customer.cart'))
            ->assertOk()
            ->assertSee('minimum order')
            ->assertSee('Not ready for checkout');
    }

    /** Ready baskets get one link to the common checkout (decision #57). */
    public function test_ready_baskets_link_to_the_common_checkout(): void
    {
        $this->addToBasket($this->item, 1);

        $this->actingAs($this->customer)
            ->get(route('customer.cart'))
            ->assertOk()
            ->assertSee('Proceed to Checkout')
            ->assertSee('href="'.route('customer.checkout').'"', false);
    }
}
