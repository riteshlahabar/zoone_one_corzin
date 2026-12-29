<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Enums\UserRole;
use App\Models\CartLine;
use App\Models\Item;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Modules\Customer\Account\Livewire\LoginRegister;
use Modules\Customer\Account\Livewire\MobileCodeSignIn;
use Modules\Customer\Account\Livewire\OtpLogin;
use Modules\Customer\Catalog\Livewire\ItemDetail;
use Tests\Smoke\Concerns\BuildsACustomerBasket;
use Tests\Smoke\Concerns\CompletesRegisterCode;
use Tests\Smoke\WhatsApp\Concerns\FakesWhatsAppEngine;
use Tests\TestCase;

/**
 * Sign in is mobile first, email second (owner, 22/12/2026); Create account
 * needs a mobile number that no other customer has.
 *
 *   php artisan test --filter=MobileFirstSignInSmokeTest
 */
final class MobileFirstSignInSmokeTest extends TestCase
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
        Mail::fake();
        $this->buildBasketFixture('mobile');
        $this->item = $this->makePublishedItem(name: 'Copper Kettle', price: '249');
        $this->customer->forceFill(['phone' => '9811100044'])->save();
    }

    /* ---------------------------------------------------------- the switch */

    public function test_both_ways_are_offered_and_email_is_one_click_away(): void
    {
        $this->get(route('customer.login'))->assertOk()
            ->assertSee('Send code on WhatsApp')->assertSee('value="email"', false)
            ->assertDontSee('id="login-email"', false);

        $this->get(route('customer.login', ['via' => 'email']))->assertOk()
            ->assertSee('id="login-email"', false)->assertSee('Email me a code')->assertDontSee('type="password"', false)
            ->assertDontSee('Send code on WhatsApp');

        Livewire::withQueryParams(['via' => '<b>odd</b>'])->test(LoginRegister::class)->assertSet('via', 'mobile');
    }

    public function test_the_email_side_asks_for_the_address_then_the_code_and_signs_in(): void
    {
        config(['login_otp.test_emails' => [$this->customer->email], 'login_otp.test_code' => '123456']);
        Livewire::test(LoginRegister::class)->set('via', 'email')->assertSeeHtml('id="login-email"');

        Livewire::test(OtpLogin::class)
            ->call('sendCode')->assertHasErrors(['email' => 'required'])->assertSet('step', 'email')
            ->set('email', $this->customer->email)->call('sendCode')
            ->assertHasNoErrors()->assertSet('step', 'code')->assertSeeHtml('id="otp-code"')
            ->set('code', '123456')->call('verify')
            ->assertRedirect(route('customer.home'));

        $this->assertAuthenticatedAs($this->customer);
    }

    /* --------------------------------------------------------- the mobile */

    public function test_a_mobile_code_continues_buy_now_to_checkout_after_a_wrong_code(): void
    {
        Livewire::test(ItemDetail::class, ['id' => $this->item->id])->call('buyNow')
            ->assertRedirect(route('customer.login'));
        Livewire::test(LoginRegister::class)->assertSee('Sign in or register to continue with your purchase.');

        $screen = Livewire::withHeaders(['Referer' => route('customer.login')])
            ->test(MobileCodeSignIn::class)->set('phone', '98111 00044')->call('sendCode');
        $code = $this->lastCode();

        $screen->set('code', $code === '000000' ? '111111' : '000000')->call('verify')
            ->assertHasErrors('code')->assertSee('more tries');
        $this->assertGuest();

        $screen->set('code', $code)->call('verify')
            ->assertRedirect(route('customer.checkout', ['buy' => CartLine::query()->sole()->id]));
        $this->assertAuthenticatedAs($this->customer);
    }

    /* ------------------------------------------------------ create account */

    public function test_create_account_needs_a_mobile_and_points_at_it_first(): void
    {
        $this->register(['phone' => ''])
            ->assertHasErrors(['phone' => 'required'])
            ->assertSee('Enter your 10-digit mobile number.')
            ->assertDispatched('crud-focus-invalid', field: 'phone');

        $this->register(['phone' => '5811100099'])->assertHasErrors(['phone' => 'regex']);
        $this->assertGuest();
    }

    public function test_a_customer_mobile_is_refused_but_a_seller_number_is_not(): void
    {
        $this->register(['phone' => '9811100044'])
            ->assertHasErrors(['phone' => 'unique'])
            ->assertSee('An account already uses that mobile number. Sign in instead.');
        $this->assertGuest();

        User::query()->create([
            'name' => 'Seller', 'email' => 'seller-77@zooneone.test', 'phone' => '9811100077',
            'password' => 'password', 'role' => UserRole::Seller, 'is_active' => true,
        ]);

        $this->register(['phone' => '9811100077'])->assertHasNoErrors()->assertRedirect();
        $this->assertSame('9811100077', User::query()->where('email', 'fresh@example.com')->value('phone'));
    }

    public function test_a_new_account_signs_in_with_its_mobile(): void
    {
        $this->register()->assertRedirect(route('customer.home'));
        Auth::logout();

        $screen = Livewire::test(MobileCodeSignIn::class)->set('phone', '9811100088')->call('sendCode');
        $screen->set('code', $this->lastCode())->call('verify')->assertRedirect();

        $this->assertAuthenticatedAs(User::query()->where('email', 'fresh@example.com')->sole());
    }

    /** @param  array<string, string>  $override */
    private function register(array $override = []): Testable
    {
        $fields = ['phone' => '9811100088', 'name' => 'Fresh Shopper', 'email' => 'fresh@example.com',
            'password' => 'secret-password', 'passwordConfirmation' => 'secret-password', ...$override];
        $screen = Livewire::test(LoginRegister::class)->call('setMode', 'register');

        foreach ($fields as $field => $value) {
            $screen->set($field, $value);
        }

        return $this->sendAndVerifyRegisterCode($screen);
    }

    private function lastCode(): string
    {
        preg_match('/\b(\d{6})\b/', (string) end($this->sentToEngine)['message'], $m);

        return $m[1];
    }
}
