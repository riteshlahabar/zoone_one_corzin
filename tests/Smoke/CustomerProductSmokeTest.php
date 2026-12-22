<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Actions\Catalog\Data\ItemData;
use App\Actions\Catalog\UpsertItemAction;
use App\Enums\SellerStatus;
use App\Enums\UserRole;
use App\Models\Cart;
use App\Models\CartLine;
use App\Models\Item;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Customer\Catalog\Livewire\ItemDetail;
use Modules\Customer\Shell\SignIn\ReturnAfterSignIn;
use Tests\Smoke\Concerns\BuildsACustomerBasket;
use Tests\TestCase;

/**
 * The storefront item detail screen: /i/{id}.
 *
 * What it is here to prove, in order of how badly it would hurt:
 *
 *  1. /i/{id} is an enumerable public id, so every row that is not publicly
 *     listed must be a 404 — a draft, an out-of-stock row, an admin-withdrawn
 *     row and a pending store's catalog.
 *  2. Add to cart posts a quantity and nothing else. The line's price comes
 *     from the catalog row, so a tampered payload cannot discount anything.
 *  3. The real HTTP route renders through the shell layout and the session
 *     middleware — driven with a signed-in session rather than actingAs()
 *     alone, which sets the guard directly and would hide a middleware bug.
 *
 *   php artisan test --filter=CustomerProductSmokeTest
 */
final class CustomerProductSmokeTest extends TestCase
{
    use BuildsACustomerBasket;
    use RefreshDatabase;

    private Item $item;

    protected function setUp(): void
    {
        parent::setUp();

        $this->buildBasketFixture('product');

        $this->item = $this->makePublishedItem(name: 'Biryani Family Pack', price: '249');
    }

    /* ------------------------------------------------------- the public page */

    public function test_a_guest_can_open_a_publicly_listed_item_through_the_real_route(): void
    {
        $response = $this->get(route('customer.item', ['id' => $this->item->id]));

        $response->assertOk()
            ->assertSee('Biryani Family Pack')
            // Money is paise formatted by App\Support\Money, never number_format.
            ->assertSee("\u{20B9}249.00")
            ->assertSee($this->store->store_name)
            // The shell's chrome, so the screen really did render in the layout.
            ->assertSee('assets/customer/tokens.css', escape: false)
            ->assertSee('assets/customer/chrome.css', escape: false)
            // …and not a second copy of the design page's own chrome.
            ->assertDontSee('CLIENT PRESENTATION DEMO')
            ->assertDontSee('zoone-demo-nav');
    }

    public function test_the_description_keeps_the_sellers_line_breaks_and_stays_escaped(): void
    {
        $this->item->forceFill(['description' => "First line\n<b>Second</b> line"])->save();

        Livewire::test(ItemDetail::class, ['id' => $this->item->id])
            ->assertSeeHtml("<p style=\"white-space:pre-line\">First line\n&lt;b&gt;Second&lt;/b&gt; line</p>");
    }

    public function test_the_page_links_to_the_store_and_the_category_rather_than_a_hand_written_url(): void
    {
        $this->get(route('customer.item', ['id' => $this->item->id]))
            ->assertOk()
            ->assertSee(route('customer.store', ['id' => $this->store->id]), escape: false)
            ->assertSee(route('customer.catalog', ['category' => $this->category->slug]), escape: false);
    }

    public function test_the_screen_does_not_invent_data_the_domain_does_not_hold(): void
    {
        $this->get(route('customer.item', ['id' => $this->item->id]))
            ->assertOk()
            // No reviews table, no MRP column, no variants table.
            ->assertDontSee('Customer Reviews')
            ->assertDontSee('Midnight Blue')
            ->assertDontSee('LOCAL DEAL');
    }

    public function test_a_stored_image_path_cannot_become_a_script_uri(): void
    {
        $this->item->update(['image_path' => 'javascript:alert(1)']);

        $this->get(route('customer.item', ['id' => $this->item->id]))
            ->assertOk()
            ->assertDontSee('javascript:alert(1)', escape: false)
            ->assertSee('assets/customer/placeholder.svg', escape: false);
    }

    /* ----------------------------------------------------------- IDOR / 404 */

    public function test_an_unpublished_item_is_a_404_and_never_a_record(): void
    {
        $draft = app(UpsertItemAction::class)->handle(ItemData::fromArray([
            'seller_id' => $this->store->id,
            'category_id' => $this->category->id,
            'name' => 'Secret Draft Thali',
            'unit_label' => '1 plate',
            'price_rupees' => '99',
        ]));

        $this->get(route('customer.item', ['id' => $draft->id]))
            ->assertNotFound()
            ->assertDontSee('Secret Draft Thali');
    }

    public function test_an_item_whose_store_is_not_approved_is_a_404(): void
    {
        $rival = $this->makeRivalStore('product-rival');
        $item = $this->makeRivalItem($rival, 'Pending Store Pack');

        $this->assertSame(SellerStatus::Pending, $rival->status);

        $this->get(route('customer.item', ['id' => $item->id]))
            ->assertNotFound()
            ->assertDontSee('Pending Store Pack');
    }

    /** Sold out opens (SoldOutProductPageSmokeTest); withdrawn by admin never does. */
    public function test_a_withdrawn_item_is_a_404(): void
    {
        // is_stock_blocked is not fillable, so set it the way an Action would.
        $this->item->forceFill(['is_stock_blocked' => true])->save();
        $this->get(route('customer.item', ['id' => $this->item->id]))->assertNotFound();
    }

    public function test_a_missing_id_is_a_404_rather_than_an_error(): void
    {
        $this->get(route('customer.item', ['id' => 987654]))->assertNotFound();
    }

    /* -------------------------------------------------------------- the cart */

    public function test_add_to_cart_sends_a_quantity_and_the_line_price_comes_from_the_catalog(): void
    {
        Livewire::actingAs($this->customer)
            ->test(ItemDetail::class, ['id' => $this->item->id])
            ->call('step', 2)
            ->assertSet('quantity', 3)
            ->call('addToCart')
            ->assertHasNoErrors()
            ->assertSet('notice', 'Biryani Family Pack is in your basket.');

        $line = CartLine::query()->firstOrFail();

        $this->assertSame(3, (int) $line->quantity);
        $this->assertSame(1, Cart::query()->count());
        // Nothing on the line stores a price: it is read off the item row.
        $this->assertSame(24900, $line->item->price()->toPaise());
    }

    public function test_a_posted_quantity_outside_the_range_is_refused(): void
    {
        Livewire::actingAs($this->customer)
            ->test(ItemDetail::class, ['id' => $this->item->id])
            ->set('quantity', CartLine::MAX_QUANTITY + 1)
            ->call('addToCart')
            ->assertHasErrors(['quantity' => 'max'])
            ->assertDispatched('crud-focus-invalid', field: 'quantity');

        $this->assertSame(0, CartLine::query()->count());
    }

    public function test_the_stepper_cannot_walk_out_of_range(): void
    {
        Livewire::actingAs($this->customer)
            ->test(ItemDetail::class, ['id' => $this->item->id])
            ->call('step', -5)
            ->assertSet('quantity', 1)
            ->call('step', 500)
            ->assertSet('quantity', CartLine::MAX_QUANTITY);
    }

    public function test_a_guest_is_sent_to_sign_in_with_the_item_remembered(): void
    {
        Livewire::test(ItemDetail::class, ['id' => $this->item->id])
            ->call('addToCart')
            ->assertRedirect(route('customer.login'));

        $this->assertSame(
            route('customer.item', ['id' => $this->item->id]),
            app(ReturnAfterSignIn::class)->take(),
        );
        $this->assertSame(0, CartLine::query()->count());
    }

    public function test_a_seller_account_browsing_the_storefront_gets_no_basket(): void
    {
        $this->assertSame(UserRole::Seller, $this->owner->role);

        Livewire::actingAs($this->owner)
            ->test(ItemDetail::class, ['id' => $this->item->id])
            ->call('addToCart')
            ->assertRedirect(route('customer.login'));

        $this->assertSame(0, CartLine::query()->count());
    }

    public function test_buy_now_fills_the_basket_then_goes_to_checkout(): void
    {
        Livewire::actingAs($this->customer)
            ->test(ItemDetail::class, ['id' => $this->item->id])
            ->call('buyNow')
            // A checkout of just this line: Buy Now buys only this item.
            ->assertRedirect(route('customer.checkout', ['buy' => CartLine::query()->sole()->id]));

        $this->assertSame(1, CartLine::query()->count());
    }

    /* --------------------------------------------------- delivery PIN check */

    public function test_the_pin_check_validates_per_field_and_names_the_invalid_one(): void
    {
        Livewire::test(ItemDetail::class, ['id' => $this->item->id])
            ->set('pincode', '12')
            ->call('checkDelivery')
            ->assertHasErrors(['pincode' => 'regex'])
            ->assertDispatched('crud-focus-invalid', field: 'pincode');
    }

    public function test_the_pin_check_uses_the_domain_serviceability_rule(): void
    {
        // The fixture store sits at 411001.
        Livewire::test(ItemDetail::class, ['id' => $this->item->id])
            ->set('pincode', '411001')
            ->call('checkDelivery')
            ->assertHasNoErrors()
            ->assertSet('deliverable', true)
            ->set('pincode', '560001')
            ->call('checkDelivery')
            ->assertSet('deliverable', false);
    }

    /* ------------------------------------------------------- session-backed */

    /**
     * actingAs() sets the guard directly and would hide a route that never ran
     * StartSession. The layout prints a CSRF token, which only exists when the
     * session middleware really ran on THIS route — and the component's
     * intended-url write, which a guest's add-to-cart performs, needs the same
     * session that EnsureCustomer writes to on the gated screens.
     */
    public function test_the_item_route_really_runs_the_session_middleware(): void
    {
        $response = $this->get(route('customer.item', ['id' => $this->item->id]));

        $response->assertOk()
            ->assertSee('name="csrf-token"', escape: false)
            ->assertSeeLivewire(ItemDetail::class);

        $this->assertNotEmpty(session()->token());

        // A guest's add-to-cart writes the return page. Over HTTP that write only
        // lands if the storefront route carries StartSession.
        $this->get(route('customer.cart'))->assertRedirect(route('customer.login'));
    }

    public function test_a_non_customer_user_row_cannot_be_handed_a_basket_by_the_screen(): void
    {
        $admin = User::query()->create([
            'name' => 'Product Admin',
            'email' => 'product-admin-browse@zooneone.test',
            'password' => 'password',
            'role' => UserRole::Admin,
            'is_active' => true,
        ]);

        Livewire::actingAs($admin)
            ->test(ItemDetail::class, ['id' => $this->item->id])
            ->call('addToCart')
            ->assertRedirect(route('customer.login'));

        $this->assertSame(0, Cart::query()->count());
    }
}
