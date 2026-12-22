<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Actions\Auth\RequestEmailOtpAction;
use App\Actions\Catalog\Data\VariantData;
use App\Actions\Catalog\SaveItemVariantAction;
use App\Models\CartLine;
use App\Models\Item;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Modules\Admin\Auth\Livewire\LoginForm;
use Modules\Customer\Account\Livewire\LoginRegister;
use Modules\Customer\Account\Livewire\OtpLogin;
use Modules\Customer\Catalog\Livewire\ItemDetail;
use Modules\Customer\Catalog\Livewire\ItemListing;
use Modules\Customer\Engagement\Livewire\FavouriteStoreButton;
use Modules\Customer\Engagement\Livewire\WishlistButton;
use Modules\Customer\Shell\SignIn\ContinueAfterSignIn;
use Modules\Customer\Shell\SignIn\PendingPurchase;
use Modules\Customer\Shell\SignIn\ReturnAfterSignIn;
use Tests\Smoke\Concerns\BuildsACustomerBasket;
use Tests\Smoke\Concerns\CompletesRegisterCode;
use Tests\Smoke\WhatsApp\Concerns\FakesWhatsAppEngine;
use Tests\TestCase;

/**
 * A guest asked to sign in continues from where they left off.
 *
 *   php artisan test --filter=ContinueAfterSignInSmokeTest
 */
final class ContinueAfterSignInSmokeTest extends TestCase
{
    use BuildsACustomerBasket;
    use CompletesRegisterCode;
    use FakesWhatsAppEngine;
    use RefreshDatabase;

    private Item $item;

    protected function setUp(): void
    {
        parent::setUp();

        $this->fakeEngine();
        $this->buildBasketFixture('continue');
        $this->item = $this->makePublishedItem(name: 'Copper Kettle', price: '249');
    }

    /* ----------------------------------------------------------- purchases */

    public function test_buy_now_continues_to_checkout_with_the_chosen_quantity(): void
    {
        $this->guestPresses('buyNow', quantity: 3);

        $this->signIn()->assertRedirect($this->buyNowCheckout());

        $line = CartLine::query()->sole();
        $this->assertSame((int) $this->item->id, (int) $line->item_id);
        $this->assertSame(3, (int) $line->quantity);
    }

    public function test_the_chosen_variation_is_the_one_bought(): void
    {
        $twoKg = app(SaveItemVariantAction::class)->handle($this->item, VariantData::fromArray([
            'label' => '2 kg', 'price_rupees' => '400', 'stock_qty' => 4,
        ]));

        Livewire::test(ItemDetail::class, ['id' => $this->item->id])
            ->call('chooseOption', $twoKg->id)
            ->call('buyNow')
            ->assertRedirect(route('customer.login'));

        $this->signIn()->assertRedirect($this->buyNowCheckout());

        $this->assertSame((int) $twoKg->id, (int) CartLine::query()->sole()->item_id);
    }

    public function test_add_to_cart_returns_to_the_product_with_the_usual_message(): void
    {
        $this->guestPresses('addToCart');

        $this->signIn()->assertRedirect($this->itemUrl());

        $this->assertSame(1, CartLine::query()->count());
        Livewire::test(ItemDetail::class, ['id' => $this->item->id])
            ->assertSet('notice', 'Copper Kettle is in your basket.')
            ->assertSet('noticeFailed', false);
    }

    public function test_a_listing_card_is_added_and_returns_to_the_listing(): void
    {
        Livewire::test(ItemListing::class, ['category' => 'biryani'])
            ->call('addToCart', $this->item->id)
            ->assertRedirect(route('customer.login'));

        $this->signIn()->assertRedirect(route('customer.catalog', ['category' => 'biryani']));
        $this->assertSame(1, CartLine::query()->count());
        $this->assertSame('Copper Kettle is in your basket.', session(ContinueAfterSignIn::NOTICE)['message']);
    }

    /** Livewire's test client sends no Referer on a button press, so the class is asked directly. */
    public function test_the_page_a_button_was_pressed_on_keeps_its_filters(): void
    {
        $listing = route('customer.catalog', ['category' => 'biryani', 'sort' => 'price-asc', 'page' => 2]);
        request()->headers->set('Referer', $listing);

        $return = app(ReturnAfterSignIn::class);
        $return->rememberThisPage(route('customer.home'));

        $this->assertSame($listing, $return->take());
    }

    public function test_the_chosen_subcategories_are_read_from_the_address(): void
    {
        $subs = Livewire::withQueryParams(['subs' => [(string) $this->category->id, '999999']])
            ->test(ItemListing::class, ['category' => $this->marketplaceCategory->slug])
            ->get('subs');

        $this->assertSame([(int) $this->category->id], $subs);
    }

    public function test_a_new_account_continues_too(): void
    {
        $this->guestPresses('buyNow');

        $this->sendAndVerifyRegisterCode(Livewire::test(LoginRegister::class)
            ->assertSee('Sign in or register to continue with your purchase.')
            ->call('setMode', 'register')
            ->set('name', 'New Shopper')
            ->set('phone', '9876501299')
            ->set('email', 'new.shopper@example.com')
            ->set('password', 'secret-password')
            ->set('passwordConfirmation', 'secret-password'))
            ->assertRedirect($this->buyNowCheckout());

        $this->assertSame(1, CartLine::query()->count());
    }

    public function test_an_email_code_continues_after_moving_between_the_screens_and_a_wrong_code(): void
    {
        config(['login_otp.test_emails' => [$this->customer->email], 'login_otp.test_code' => '123456']);
        $this->guestPresses('buyNow');

        Livewire::test(LoginRegister::class);
        app(RequestEmailOtpAction::class)->handle($this->customer->email);

        Livewire::withHeaders(['Referer' => route('customer.login')])
            ->test(OtpLogin::class)
            ->set('step', 'code')
            ->set('email', $this->customer->email)
            ->set('code', '654321')->call('verify')->assertHasErrors()
            ->set('code', '123456')->call('verify')
            ->assertRedirect($this->buyNowCheckout());

        $this->assertSame(1, CartLine::query()->count());
    }

    public function test_a_refused_purchase_shows_the_reason_on_the_product_page(): void
    {
        $this->guestPresses('buyNow');
        $this->item->forceFill(['is_in_stock' => false])->save();

        $this->signIn()->assertRedirect($this->itemUrl());

        $this->assertSame(0, CartLine::query()->count());
        $this->assertTrue(session(ContinueAfterSignIn::NOTICE)['failed']);
        $this->assertStringContainsString('Copper Kettle', session(ContinueAfterSignIn::NOTICE)['message']);
    }

    public function test_a_withdrawn_product_does_not_lead_to_an_error_page(): void
    {
        $this->guestPresses('buyNow');
        $this->item->delete();

        $this->signIn()->assertRedirect(route('customer.home'));
        $this->assertSame('That item is no longer available.', session(ContinueAfterSignIn::NOTICE)['message']);
    }

    public function test_an_expired_purchase_is_not_made_and_says_so(): void
    {
        $this->guestPresses('buyNow');
        Livewire::test(LoginRegister::class);
        $this->travel(50)->minutes();

        $this->signIn(route('customer.login'))->assertRedirect($this->itemUrl());

        $this->assertSame(0, CartLine::query()->count());
        $this->assertTrue(session(ContinueAfterSignIn::NOTICE)['failed']);
    }

    /* ----------------------------------------------------------- abandoned */

    public function test_header_login_from_another_page_drops_the_purchase(): void
    {
        $this->guestPresses('buyNow');
        Livewire::test(LoginRegister::class);
        $store = route('customer.store', ['id' => $this->store->id]);

        $this->signIn($store)->assertRedirect($store);
        $this->assertSame(0, CartLine::query()->count());
    }

    public function test_opening_login_directly_goes_home_and_drops_the_purchase(): void
    {
        $this->guestPresses('buyNow');
        Livewire::withHeaders(['Referer' => $this->itemUrl()])->test(LoginRegister::class);

        // An emptied header reads as a plain typed-in visit.
        $this->signIn('')->assertRedirect(route('customer.home'));
        $this->assertSame(0, CartLine::query()->count());
    }

    /* --------------------------------------------------------- other pages */

    public function test_the_hearts_return_to_their_page(): void
    {
        Livewire::test(WishlistButton::class, ['itemId' => $this->item->id])->call('toggle');
        $this->assertSame($this->itemUrl(), app(ReturnAfterSignIn::class)->take());

        Livewire::test(FavouriteStoreButton::class, ['sellerId' => $this->store->id])->call('toggle');
        $this->assertSame(route('customer.store', ['id' => $this->store->id]), app(ReturnAfterSignIn::class)->take());
    }

    public function test_only_storefront_screens_are_returned_to(): void
    {
        $return = app(ReturnAfterSignIn::class);

        foreach ([
            'https://evil.test/', '//evil.test', 'javascript:alert(1)', url('/').'@evil.test/',
            route('customer.login'), route('customer.login.code'), route('customer.logout'),
            route('customer.brand.logo'), route('customer.order.invoice', ['id' => 1]),
            route('admin.login'), route('admin.dashboard'), route('seller.login'), route('seller.dashboard'),
        ] as $url) {
            $return->remember($url);
            $this->assertNull($return->take(), $url);
        }
    }

    public function test_a_storefront_page_never_catches_an_admin_sign_in(): void
    {
        $this->get(route('customer.cart'))->assertRedirect(route('customer.login'));

        Livewire::test(LoginForm::class)
            ->set('email', $this->marketplaceAdmin->email)
            ->set('password', 'password')
            ->call('login')
            ->assertRedirect(route('admin.dashboard'));
    }

    public function test_signing_out_forgets_everything(): void
    {
        app(ReturnAfterSignIn::class)->remember($this->itemUrl());
        app(PendingPurchase::class)->remember((int) $this->item->id, null, 1, buyNow: true);

        $this->actingAs($this->customer)->post(route('customer.logout'))->assertRedirect(route('customer.home'));

        $this->assertFalse(app(PendingPurchase::class)->isWaiting());
        $this->assertNull(app(ReturnAfterSignIn::class)->take());
    }

    /* ------------------------------------------------------------- helpers */

    private function guestPresses(string $button, int $quantity = 1): void
    {
        Livewire::test(ItemDetail::class, ['id' => $this->item->id])
            ->set('quantity', $quantity)
            ->call($button)
            ->assertRedirect(route('customer.login'));

        $this->assertSame(0, CartLine::query()->count(), 'Nothing is bought before sign-in.');
    }

    private function signIn(?string $referer = null): Testable
    {
        return ($referer === null ? Livewire::getFacadeRoot() : Livewire::withHeaders(['Referer' => $referer]))
            ->test(LoginRegister::class)
            ->set('email', $this->customer->email)
            ->set('password', 'password')
            ->call('signIn');
    }

    /** Buy Now opens a checkout of just the one line it put in the basket. */
    private function buyNowCheckout(): string
    {
        return route('customer.checkout', ['buy' => CartLine::query()->sole()->id]);
    }

    private function itemUrl(): string
    {
        return route('customer.item', ['id' => $this->item->id]);
    }
}
