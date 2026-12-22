<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Actions\Engagement\SaveToWishlistAction;
use App\Enums\UserRole;
use App\Models\Item;
use App\Models\User;
use App\Models\WishlistItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Livewire\Livewire;
use Modules\Customer\Account\Livewire\LoginRegister;
use Modules\Customer\Engagement\Livewire\WishlistButton;
use Modules\Customer\Shell\SignIn\ContinueAfterSignIn;
use Tests\Smoke\Concerns\BuildsACustomerBasket;
use Tests\TestCase;

/**
 * The wishlist heart on every storefront product card: shown, saved state,
 * the one toggle endpoint, the guest round trip through sign-in, and the
 * IDOR and visibility proofs.
 *
 *   php artisan test --filter=CardWishlistHeartSmokeTest
 */
final class CardWishlistHeartSmokeTest extends TestCase
{
    use BuildsACustomerBasket;
    use RefreshDatabase;

    private Item $item;

    protected function setUp(): void
    {
        parent::setUp();

        $this->buildBasketFixture('heart');
        $this->item = $this->makePublishedItem(name: 'Copper Kettle', price: '249');
    }

    public function test_a_guest_sees_an_empty_heart_on_every_product_card_place(): void
    {
        $this->makePublishedItem(name: 'Brass Lamp');

        foreach ([
            route('customer.home'),
            route('customer.catalog', ['category' => 'biryani']),
            route('customer.search', ['q' => 'Copper']),
            route('customer.store', ['id' => $this->store->id]),
            // The related strips under another product of the same store and category.
            route('customer.item', ['id' => Item::query()->where('name', 'Brass Lamp')->value('id')]),
        ] as $page) {
            $this->get($page)->assertOk()
                ->assertSee($this->heartUrl(), false)
                ->assertSee('aria-label="Save to wishlist"', false)
                ->assertDontSee('aria-label="Remove from wishlist"', false);
        }
    }

    public function test_a_saved_item_shows_a_filled_heart_with_one_query_per_page(): void
    {
        app(SaveToWishlistAction::class)->handle($this->customer, $this->item);
        $this->makePublishedItem(name: 'Brass Lamp');
        $this->makePublishedItem(name: 'Steel Tumbler');

        $reads = 0;
        DB::listen(function ($query) use (&$reads): void {
            if (str_contains($query->sql, 'from "wishlist_items"')) {
                $reads++;
            }
        });

        $this->actingAs($this->customer)
            ->get(route('customer.catalog', ['category' => 'biryani']))
            ->assertOk()
            ->assertSee('aria-label="Remove from wishlist"', false)
            ->assertSee('aria-label="Save to wishlist"', false);

        $this->assertSame(1, $reads, 'Three cards, one wishlist read.');
    }

    public function test_the_heart_saves_and_removes_and_the_wishlist_page_follows(): void
    {
        $this->actingAs($this->customer)->postJson($this->heartUrl(), ['save' => true])
            ->assertOk()->assertJson(['saved' => true]);
        // A second tap of "save" is not a toggle back.
        $this->postJson($this->heartUrl(), ['save' => true])->assertOk()->assertJson(['saved' => true]);

        $this->assertSame(1, WishlistItem::query()->where('customer_id', $this->customer->id)->count());
        $this->get(route('customer.account.wishlist'))->assertOk()->assertSee('Copper Kettle');

        $this->postJson($this->heartUrl(), ['save' => false])->assertOk()->assertJson(['saved' => false]);

        $this->assertSame(0, WishlistItem::query()->count());
        $this->get(route('customer.account.wishlist'))->assertOk()->assertDontSee('Copper Kettle');
    }

    public function test_the_wanted_state_is_required(): void
    {
        $this->actingAs($this->customer)->postJson($this->heartUrl(), [])
            ->assertStatus(422)->assertJsonValidationErrors(['save' => 'Say whether to save or remove the item.']);
    }

    public function test_a_guest_signs_in_and_returns_to_the_same_page_with_it_saved(): void
    {
        $listing = route('customer.catalog', ['category' => 'biryani', 'sort' => 'price-asc']);

        $this->withHeaders(['Referer' => $listing])
            ->postJson($this->heartUrl(), ['save' => true])
            ->assertStatus(401)
            ->assertJson(['redirect' => route('customer.login')]);
        $this->assertSame(0, WishlistItem::query()->count(), 'Nothing is saved before sign-in.');

        Livewire::test(LoginRegister::class)
            ->set('email', $this->customer->email)
            ->set('password', 'password')
            ->call('signIn')
            ->assertRedirect($listing);

        $this->assertTrue(WishlistItem::query()
            ->where('customer_id', $this->customer->id)->where('item_id', $this->item->id)->exists());
        $this->assertSame('Copper Kettle is saved to your wishlist.', session(ContinueAfterSignIn::NOTICE)['message']);
    }

    /** The "Save to wishlist" button on the product page does the same as the card heart. */
    public function test_the_product_page_button_saves_after_a_guest_signs_in(): void
    {
        Livewire::test(WishlistButton::class, ['itemId' => $this->item->id])
            ->call('toggle')
            ->assertRedirect(route('customer.login'));
        $this->assertSame(0, WishlistItem::query()->count(), 'Nothing is saved before sign-in.');

        Livewire::test(LoginRegister::class)
            ->set('email', $this->customer->email)
            ->set('password', 'password')
            ->call('signIn')
            ->assertRedirect(route('customer.item', ['id' => $this->item->id]));

        $this->assertTrue(WishlistItem::query()
            ->where('customer_id', $this->customer->id)->where('item_id', $this->item->id)->exists());
        $this->assertSame('Copper Kettle is saved to your wishlist.', session(ContinueAfterSignIn::NOTICE)['message']);
    }

    public function test_another_customers_wishlist_is_never_touched(): void
    {
        $stranger = $this->makeStranger();
        app(SaveToWishlistAction::class)->handle($stranger, $this->item);

        $this->actingAs($this->customer)->postJson($this->heartUrl(), ['save' => false])->assertOk();
        $this->postJson($this->heartUrl(), ['save' => true])->assertOk();

        $this->assertSame(1, WishlistItem::query()->where('customer_id', $stranger->id)->count());
        $this->assertSame(1, WishlistItem::query()->where('customer_id', $this->customer->id)->count());

        // The customer's page shows their own state, not the stranger's.
        $this->actingAs($stranger)->postJson($this->heartUrl(), ['save' => false])->assertOk();
        $this->assertSame(1, WishlistItem::query()->where('customer_id', $this->customer->id)->count());
    }

    public function test_a_hidden_or_missing_item_is_refused(): void
    {
        // The rival store is still pending, so its item is not publicly listed.
        $hidden = $this->makeRivalItem($this->makeRivalStore('heart-hidden'));

        $this->actingAs($this->customer)
            ->postJson(route('customer.wishlist.heart', ['id' => $hidden->id]), ['save' => true])
            ->assertNotFound();
        $this->postJson(route('customer.wishlist.heart', ['id' => 999999]), ['save' => true])->assertNotFound();

        $this->assertSame(0, WishlistItem::query()->count());
    }

    public function test_a_seller_account_has_no_heart_and_cannot_save(): void
    {
        $this->actingAs($this->owner)
            ->get(route('customer.catalog', ['category' => 'biryani']))
            ->assertOk()
            ->assertDontSee($this->heartUrl(), false);

        $this->postJson($this->heartUrl(), ['save' => true])->assertForbidden();
        $this->assertSame(0, WishlistItem::query()->count());
    }

    public function test_the_endpoint_is_post_only_rate_limited_and_in_the_web_group(): void
    {
        $route = Route::getRoutes()->getByName('customer.wishlist.heart');

        $this->assertSame(['POST'], $route->methods());
        $this->assertContains('web', $route->gatherMiddleware());
        $this->assertContains('throttle:60,1', $route->gatherMiddleware());
    }

    private function heartUrl(): string
    {
        return route('customer.wishlist.heart', ['id' => $this->item->id]);
    }

    private function makeStranger(): User
    {
        return User::query()->create([
            'name' => 'Someone Else',
            'email' => 'heart-stranger@zooneone.test',
            'password' => 'password',
            'role' => UserRole::Customer,
            'is_active' => true,
        ]);
    }
}
