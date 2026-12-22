<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Actions\Catalog\SyncItemVariantsAction;
use App\Actions\Seller\ApproveSellerAction;
use App\Enums\BusinessType;
use App\Models\Cart;
use App\Models\CartLine;
use App\Models\Item;
use App\Models\SellerWeeklyHour;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Modules\Customer\Account\Livewire\LoginRegister;
use Modules\Customer\Account\Livewire\MobileCodeSignIn;
use Modules\Customer\Catalog\Livewire\ItemDetail;
use Modules\Customer\Catalog\Livewire\ItemListing;
use Modules\Customer\Search\Livewire\SearchResults;
use Modules\Customer\Shell\SignIn\ContinueAfterSignIn;
use Modules\Customer\Shell\SignIn\PendingPurchase;
use Tests\Smoke\Concerns\BuildsACustomerBasket;
use Tests\Smoke\Concerns\CompletesRegisterCode;
use Tests\Smoke\WhatsApp\Concerns\FakesWhatsAppEngine;
use Tests\TestCase;

/**
 * A guest's dish at a Food store (restaurant) is held through sign-in the same
 * way a product is: the variation (Half/Full), the plates and Buy Now.
 *
 *   php artisan test --filter=FoodContinueAfterSignInSmokeTest
 */
final class FoodContinueAfterSignInSmokeTest extends TestCase
{
    use BuildsACustomerBasket;
    use CompletesRegisterCode;
    use FakesWhatsAppEngine;
    use RefreshDatabase;

    private Item $dish;

    private Item $half;

    protected function setUp(): void
    {
        parent::setUp();
        $this->fakeEngine();
        Mail::fake();

        $this->buildBasketFixture('food-hold');
        // The store's own category makes it a restaurant: its listings are dishes.
        $this->marketplaceCategory->forceFill(['business_type' => BusinessType::Food->value])->save();
        $this->customer->forceFill(['phone' => '9811100044'])->save();

        $this->dish = $this->makePublishedItem(name: 'Paneer Tikka', price: '200');
        $this->dish->forceFill(['food_type' => 'veg', 'stock_qty' => null, 'product_type' => 'variable'])->save();
        $this->half = $this->portion('Half', '120');
        $this->portion('Full', '200');
        $this->dish->refresh();
    }

    /* ---------------------------------------------- the three ways to sign in */

    public function test_a_mobile_code_adds_the_half_plate_twice_and_returns_to_the_dish(): void
    {
        $this->guestAddsHalf(plates: 2);

        $screen = Livewire::withHeaders(['Referer' => route('customer.login')])
            ->test(MobileCodeSignIn::class)->set('phone', '9811100044')->call('sendCode');
        $screen->set('code', $this->lastCode())->call('verify')->assertRedirect($this->dishUrl());

        $this->assertHalfInBasket(plates: 2);
    }

    public function test_email_and_password_add_the_half_plate_twice(): void
    {
        $this->guestAddsHalf(plates: 2);

        $this->signIn()->assertRedirect($this->dishUrl());

        $this->assertHalfInBasket(plates: 2);
        Livewire::actingAs($this->customer)->test(ItemDetail::class, ['id' => $this->dish->id])
            ->assertSet('notice', 'Paneer Tikka (Half) is in your basket.')
            ->assertSet('noticeFailed', false)
            ->assertSet('optionId', (int) $this->half->id);
    }

    public function test_a_new_account_adds_the_half_plate_twice(): void
    {
        $this->guestAddsHalf(plates: 2);

        $this->sendAndVerifyRegisterCode(Livewire::test(LoginRegister::class)
            ->assertSee('Sign in or register to continue with your purchase.')
            ->call('setMode', 'register')
            ->set('name', 'Hungry Guest')->set('phone', '9811100088')->set('email', 'hungry@example.com')
            ->set('password', 'secret-password')->set('passwordConfirmation', 'secret-password'))
            ->assertRedirect($this->dishUrl());

        $line = CartLine::query()->sole();
        $this->assertSame([(int) $this->half->id, 2], [(int) $line->item_id, (int) $line->quantity]);
    }

    /* ------------------------------------------------------------- Buy Now */

    public function test_buy_now_opens_checkout_with_only_that_dish(): void
    {
        $dosa = $this->makePublishedItem(name: 'Masala Dosa', price: '110');
        $this->addToBasket($dosa);

        $this->guestPresses('buyNow', plates: 3);
        $this->signIn()->assertRedirect($this->lineCheckout($this->half));

        $this->assertSame(2, CartLine::query()->count(), 'The dosa already in the basket stays.');
        $this->assertSame(3, (int) $this->lineOf($this->half)->quantity);
    }

    public function test_another_restaurants_basket_is_kept_apart(): void
    {
        $rival = $this->makeRivalStore('food-hold');
        $this->giveVerifiedKyc($rival);
        app(ApproveSellerAction::class)->handle($rival, $this->marketplaceAdmin);
        $rival->refresh()->forceFill(['is_published' => true])->save();
        $this->addToBasket($this->makeRivalItem($rival, 'Rival Thali'));

        $this->guestPresses('buyNow', plates: 2);
        $this->signIn()->assertRedirect($this->lineCheckout($this->half));

        // One basket per restaurant, as for any store: two baskets, nothing mixed.
        $this->assertSame(2, Cart::query()->where('customer_id', $this->customer->id)->count());
        $this->assertSame((int) $this->store->id, (int) $this->lineOf($this->half)->cart->seller_id);
    }

    /* ---------------------------------------------------- listings and search */

    public function test_a_plain_dish_card_on_a_listing_is_added_and_returns_there(): void
    {
        $dosa = $this->makePublishedItem(name: 'Masala Dosa', price: '110');

        Livewire::test(ItemListing::class, ['category' => 'biryani'])
            ->assertSee('Choose Option')
            ->call('addToCart', $dosa->id)
            ->assertRedirect(route('customer.login'));

        $this->signIn()->assertRedirect(route('customer.catalog', ['category' => 'biryani']));
        $this->assertSame((int) $dosa->id, (int) CartLine::query()->sole()->item_id);
        $this->assertSame('Masala Dosa is in your basket.', session(ContinueAfterSignIn::NOTICE)['message']);
    }

    public function test_a_dish_card_in_search_is_held_too(): void
    {
        $dosa = $this->makePublishedItem(name: 'Masala Dosa', price: '110');

        Livewire::withQueryParams(['q' => 'dosa', 'in' => 'food'])->test(SearchResults::class)
            ->assertSee('Masala Dosa')
            ->call('addToCart', $dosa->id)
            ->assertRedirect(route('customer.login'));

        $this->signIn()->assertRedirect();
        $this->assertSame((int) $dosa->id, (int) CartLine::query()->sole()->item_id);
    }

    /* ------------------------------------------------------------ the edges */

    public function test_a_portion_made_unavailable_meanwhile_says_so_on_the_dish(): void
    {
        $this->guestAddsHalf(plates: 2);
        $this->half->forceFill(['is_in_stock' => false])->save();

        $this->signIn()->assertRedirect($this->dishUrl());

        $this->assertSame(0, CartLine::query()->count());
        $this->assertTrue(session(ContinueAfterSignIn::NOTICE)['failed']);
        $this->assertStringContainsString('Paneer Tikka', session(ContinueAfterSignIn::NOTICE)['message']);
        $this->actingAs($this->customer)->get($this->dishUrl())->assertOk();
    }

    public function test_a_restaurant_taken_off_the_site_meanwhile_gives_a_message_not_an_error(): void
    {
        $this->guestAddsHalf(plates: 2);
        $this->store->forceFill(['is_published' => false])->save();

        $this->signIn()->assertRedirect(route('customer.home'));

        $this->assertSame(0, CartLine::query()->count());
        $this->assertSame('That item is no longer available.', session(ContinueAfterSignIn::NOTICE)['message']);
    }

    /** A basket may outlive opening hours (existing rule); checkout opens and refuses the order. */
    public function test_a_restaurant_closed_for_now_still_takes_the_dish_and_checkout_opens(): void
    {
        $this->guestPresses('buyNow', plates: 2);
        SellerWeeklyHour::query()->where('seller_id', $this->store->id)->update(['is_closed' => true]);

        $this->signIn()->assertRedirect($this->lineCheckout($this->half));

        $this->assertSame(2, (int) $this->lineOf($this->half)->quantity);
        $this->actingAs($this->customer)->get($this->lineCheckout($this->half))->assertOk();
        $this->get($this->dishUrl())->assertOk()->assertSee('is closed right now');
    }

    public function test_the_dish_is_held_45_minutes_and_not_longer(): void
    {
        $this->guestAddsHalf(plates: 2);
        Livewire::test(LoginRegister::class);
        $this->travel(44)->minutes();
        $this->assertTrue(app(PendingPurchase::class)->isWaiting());

        $this->travel(2)->minutes();
        $this->signIn(route('customer.login'))->assertRedirect($this->dishUrl());

        $this->assertSame(0, CartLine::query()->count());
        $this->assertStringContainsString('Paneer Tikka was not added', session(ContinueAfterSignIn::NOTICE)['message']);
    }

    public function test_signing_out_forgets_the_dish(): void
    {
        $this->guestAddsHalf(plates: 2);

        $this->actingAs($this->customer)->post(route('customer.logout'))->assertRedirect(route('customer.home'));
        $this->assertFalse(app(PendingPurchase::class)->isWaiting());
    }

    /* ------------------------------------------------------------- helpers */

    /** A Half/Full portion row, built as PanelStockSmokeTest builds variations; a portion has no stock count. */
    private function portion(string $label, string $price): Item
    {
        $portion = new Item([
            'seller_id' => $this->dish->seller_id, 'category_id' => $this->dish->category_id,
            'parent_item_id' => $this->dish->id, 'name' => $this->dish->name,
            'slug' => $this->dish->slug.'-'.strtolower($label), 'unit_label' => $label,
            'price_paise' => (int) $price * 100, 'stock_qty' => null, 'is_in_stock' => true,
        ]);
        $portion->forceFill(['status' => $this->dish->status->value])->save();
        app(SyncItemVariantsAction::class)->handle($this->dish->refresh());

        return $portion->refresh();
    }

    private function guestAddsHalf(int $plates): void
    {
        $this->guestPresses('addToCart', $plates);
    }

    private function guestPresses(string $button, int $plates): void
    {
        $page = Livewire::test(ItemDetail::class, ['id' => $this->dish->id])->call('chooseOption', $this->half->id);

        for ($i = 1; $i < $plates; $i++) {
            $page->call('step', 1);
        }

        $page->assertSet('quantity', $plates)->call($button)->assertRedirect(route('customer.login'));
        $this->assertSame(0, CartLine::query()->where('item_id', $this->half->id)->count(), 'Nothing is bought before sign-in.');
    }

    private function signIn(?string $referer = null): Testable
    {
        return ($referer === null ? Livewire::getFacadeRoot() : Livewire::withHeaders(['Referer' => $referer]))
            ->test(LoginRegister::class)
            ->set('via', 'email')
            ->set('email', $this->customer->email)
            ->set('password', 'password')
            ->call('signIn');
    }

    private function assertHalfInBasket(int $plates): void
    {
        $this->assertAuthenticatedAs($this->customer);
        $line = CartLine::query()->sole();
        $this->assertSame([(int) $this->half->id, $plates], [(int) $line->item_id, (int) $line->quantity]);
    }

    private function lineOf(Item $option): CartLine
    {
        return CartLine::query()->where('item_id', $option->id)->sole();
    }

    private function lineCheckout(Item $option): string
    {
        return route('customer.checkout', ['buy' => $this->lineOf($option)->id]);
    }

    private function dishUrl(): string
    {
        return route('customer.item', ['id' => $this->dish->id]);
    }

    private function lastCode(): string
    {
        preg_match('/\b(\d{6})\b/', (string) end($this->sentToEngine)['message'], $m);

        return $m[1];
    }
}
