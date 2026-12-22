<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Modules\Customer\Account\Livewire\LoginRegister;
use Modules\Customer\Shell\SignIn\ReturnAfterSignIn;
use Tests\Smoke\Concerns\BuildsACustomerBasket;
use Tests\Smoke\Concerns\CompletesRegisterCode;
use Tests\Smoke\WhatsApp\Concerns\FakesWhatsAppEngine;
use Tests\TestCase;

/**
 * The storefront's front door: the account gate over /account, /account/dashboard
 * and /account/addresses, and the one screen that opens it — /login, which is
 * sign-in and registration together as the design has them.
 *
 * The gate tests go through the HTTP kernel rather than actingAs() alone,
 * because EnsureCustomer writes the return page to the session and a component
 * test would never notice if the session were missing from the stack.
 *
 * Throttling, the credentials array and session regeneration mirror
 * modules/Seller/Auth/Livewire/Login.php, and these tests are the guard that
 * keeps the storefront from becoming the softer of the two front doors.
 *
 *   php artisan test --filter=CustomerAccountScreensSmokeTest
 */
final class CustomerAccountScreensSmokeTest extends TestCase
{
    use BuildsACustomerBasket;
    use CompletesRegisterCode;
    use FakesWhatsAppEngine;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->fakeEngine();
        $this->buildBasketFixture('account-screens');
    }

    /* ------------------------------------------------- the gate and the URLs */

    public function test_a_guest_is_sent_to_the_sign_in_screen_with_the_session_live(): void
    {
        foreach (['customer.account', 'customer.account.dashboard', 'customer.account.addresses'] as $name) {
            $this->get(route($name))->assertRedirect(route('customer.login'));
        }

        $this->assertSame(route('customer.account.addresses'), app(ReturnAfterSignIn::class)->take());
    }

    public function test_the_sign_in_screen_renders_for_a_guest_without_the_design_chrome(): void
    {
        $this->get(route('customer.login'))
            ->assertOk()
            ->assertSee('Welcome back')
            ->assertSee('Create account')
            // The shell's chrome, not the design page's own.
            ->assertSee('<header class="header">', false)
            ->assertDontSee('CLIENT PRESENTATION DEMO')
            ->assertDontSee('zoone-demo-nav');
    }

    /**
     * The page's own CSS and the shared account-rail CSS both reach the shell's
     * <head> through @push('styles') — the second one from inside an included
     * partial, which is the whole reason the rail's CSS is only written once.
     */
    public function test_the_page_css_is_pushed_into_the_shell_head(): void
    {
        $html = (string) $this->actingAs($this->customer)
            ->get(route('customer.account'))->getContent();

        $head = mb_strpos($html, '</head>');
        $pageCss = mb_strpos($html, '.profilegrid');
        $railCss = mb_strpos($html, '.accountlayout');

        $this->assertNotFalse($pageCss, 'the profile page CSS is missing');
        $this->assertNotFalse($railCss, 'the shared account rail CSS is missing');
        $this->assertTrue($pageCss < $head, 'page CSS must be pushed into <head>');
        $this->assertTrue($railCss < $head, 'the rail CSS must be pushed into <head>');
    }

    public function test_the_three_account_screens_render_for_their_owner(): void
    {
        $this->makeAddress();

        $this->actingAs($this->customer)
            ->get(route('customer.account'))->assertOk()->assertSee('My Profile');

        $this->actingAs($this->customer)
            ->get(route('customer.account.dashboard'))->assertOk()->assertSee('Orders placed');

        $this->actingAs($this->customer)
            ->get(route('customer.account.addresses'))->assertOk()->assertSee('My Addresses');
    }

    public function test_a_seller_account_cannot_reach_the_customer_account_screens(): void
    {
        $this->actingAs($this->owner)
            ->get(route('customer.account'))
            ->assertRedirect(route('customer.login'));
    }

    /* ------------------------------------------------------- sign in and up */

    public function test_a_customer_signs_in_and_the_session_is_regenerated(): void
    {
        $before = session()->getId();

        Livewire::test(LoginRegister::class)
            ->set('email', $this->customer->email)
            ->set('password', 'password')
            ->call('signIn')
            ->assertRedirect(route('customer.home'));

        $this->assertAuthenticatedAs($this->customer);
        $this->assertNotSame($before, session()->getId(), 'the session id must change on sign-in');
    }

    public function test_a_wrong_password_and_a_seller_password_fail_with_the_same_message(): void
    {
        $message = 'Those credentials do not match our records.';

        Livewire::test(LoginRegister::class)
            ->set('email', $this->customer->email)
            ->set('password', 'not-the-password')
            ->call('signIn')
            ->assertHasErrors('email')
            ->assertSee($message);

        $this->assertGuest();

        // A seller's real password, typed into the customer form. The role is
        // part of the credentials, so the attempt never succeeds — and the
        // wording gives nothing away.
        Livewire::test(LoginRegister::class)
            ->set('email', $this->owner->email)
            ->set('password', 'password')
            ->call('signIn')
            ->assertHasErrors('email')
            ->assertSee($message);

        $this->assertGuest();
    }

    public function test_a_deactivated_customer_cannot_sign_in(): void
    {
        $this->customer->forceFill(['is_active' => false])->save();

        Livewire::test(LoginRegister::class)
            ->set('email', $this->customer->email)
            ->set('password', 'password')
            ->call('signIn')
            ->assertHasErrors('email');

        $this->assertGuest();
    }

    public function test_sign_in_is_throttled_after_five_attempts(): void
    {
        RateLimiter::clear('customer-login:'.$this->customer->email.'|127.0.0.1');

        for ($attempt = 1; $attempt <= 5; $attempt++) {
            Livewire::test(LoginRegister::class)
                ->set('email', $this->customer->email)
                ->set('password', 'wrong-'.$attempt)
                ->call('signIn')
                ->assertHasErrors('email');
        }

        // The sixth is refused before Auth::attempt() is reached, so the right
        // password would not help either.
        Livewire::test(LoginRegister::class)
            ->set('email', $this->customer->email)
            ->set('password', 'password')
            ->call('signIn')
            ->assertHasErrors('email')
            ->assertSee('Too many attempts');

        $this->assertGuest();
    }

    public function test_sign_in_reports_each_empty_field_specifically(): void
    {
        Livewire::test(LoginRegister::class)
            ->call('signIn')
            ->assertHasErrors(['email' => 'required', 'password' => 'required'])
            ->assertSee('Enter the email address you registered with.')
            ->assertSee('Enter your password.')
            ->assertDispatched('crud-focus-invalid', field: 'email');
    }

    public function test_registering_creates_an_active_customer_and_signs_them_in(): void
    {
        $this->sendAndVerifyRegisterCode(Livewire::test(LoginRegister::class)
            ->call('setMode', 'register')
            ->set('name', 'New Shopper')
            ->set('email', 'New.Shopper@Example.com')
            ->set('phone', '9876501234')
            ->set('password', 'secret-password')
            ->set('passwordConfirmation', 'secret-password'))
            ->assertRedirect(route('customer.home'));

        $created = User::query()->where('email', 'new.shopper@example.com')->firstOrFail();

        $this->assertSame(UserRole::Customer, $created->role);
        $this->assertTrue($created->is_active);
        $this->assertAuthenticatedAs($created);
    }

    public function test_registration_rejects_a_taken_email_a_bad_phone_and_a_mismatch(): void
    {
        Livewire::test(LoginRegister::class)
            ->call('setMode', 'register')
            ->set('name', 'Clash')
            ->set('email', $this->customer->email)
            ->set('phone', '1234567890')
            ->set('password', 'secret-password')
            ->set('passwordConfirmation', 'something-else')
            ->call('sendRegisterCode')
            ->assertHasErrors(['email' => 'unique', 'phone' => 'regex', 'password' => 'same'])
            ->assertSee('An account already uses that email address. Sign in instead.')
            ->assertSee('Enter a 10-digit mobile number starting with 6, 7, 8 or 9.')
            ->assertSee('The two passwords do not match.');

        $this->assertGuest();
    }

    public function test_signup_is_throttled_after_five_accounts_from_one_connection(): void
    {
        RateLimiter::clear('customer-signup:127.0.0.1');

        foreach (range(1, 5) as $n) {
            $this->signUp($n)
                ->assertRedirect(route('customer.home'));

            Auth::logout();
        }

        // Keyed by IP, not email, so a sixth brand-new address is refused too,
        // and refused before RegisterCustomerAction is reached.
        $this->signUp(6)
            ->assertHasErrors('email')
            ->assertSee('Several accounts have already been created from here')
            ->assertDispatched('crud-focus-invalid', field: 'email');

        $this->assertGuest();
        $this->assertFalse(User::query()->where('email', 'shopper-6@example.com')->exists());
    }

    /** One well-formed signup, so the throttle test reads as five attempts. */
    private function signUp(int $n): Testable
    {
        $screen = Livewire::test(LoginRegister::class)
            ->call('setMode', 'register')
            ->set('name', 'New Shopper')
            ->set('email', "shopper-{$n}@example.com")
            ->set('phone', '987650123'.$n)
            ->set('password', 'secret-password')
            ->set('passwordConfirmation', 'secret-password');

        return $this->sendAndVerifyRegisterCode($screen);
    }
}
