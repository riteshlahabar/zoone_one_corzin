<?php

declare(strict_types=1);

namespace Tests\Smoke\WhatsApp;

use App\Enums\PhoneOtpPurpose;
use App\Enums\UserRole;
use App\Mail\LoginOtpMail;
use App\Models\PhoneOtp;
use App\Models\User;
use App\Models\WhatsAppMessage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Modules\Seller\Auth\Livewire\Login;
use Modules\Seller\Auth\Livewire\MobileCodeSignIn;
use Modules\Seller\Auth\Livewire\Register;
use Tests\Smoke\WhatsApp\Concerns\DrivesSellerMobileSignIn;
use Tests\Smoke\WhatsApp\Concerns\FakesWhatsAppEngine;
use Tests\TestCase;

/**
 * /seller/login works like the customer sign-in (owner, 22/12/2026): a Mobile
 * number | Email switch, mobile first. What it refuses is in
 * SellerMobileSignInGuardsSmokeTest.
 *
 *   php artisan test --filter=SellerMobileSignInSmokeTest
 */
final class SellerMobileSignInSmokeTest extends TestCase
{
    use DrivesSellerMobileSignIn;
    use FakesWhatsAppEngine;
    use RefreshDatabase;

    private User $seller;

    protected function setUp(): void
    {
        parent::setUp();
        $this->fakeEngine();
        Mail::fake();
        $this->seller = $this->user('9811100011', UserRole::Seller);
    }

    public function test_the_login_page_opens_on_mobile_and_the_switch_shows_email_and_password(): void
    {
        $this->get(route('seller.login'))->assertOk()
            ->assertSeeInOrder(['Mobile number', 'Email', 'Send code on WhatsApp'])
            ->assertDontSee('id="loginId"', false)->assertDontSee('id="loginPassword"', false);

        $this->get(route('seller.login', ['via' => 'email']))->assertOk()
            ->assertSee('id="loginId"', false)->assertSee('id="loginPassword"', false)
            ->assertSee('Forgot password?')->assertSee('Sign in to Vendor Portal')
            ->assertDontSee('Send code on WhatsApp');

        // Anything else in the address reads as mobile.
        $this->get(route('seller.login', ['via' => 'admin']))->assertOk()->assertSee('Send code on WhatsApp');

        Livewire::test(Login::class)
            ->assertSet('via', 'mobile')->assertSee('Send code on WhatsApp')
            ->set('via', 'email')->assertSee('Email address')->assertDontSee('Send code on WhatsApp')
            ->set('password', 'half-typed')->set('via', 'mobile')->assertSet('password', '')->assertSee('Send code on WhatsApp');
    }

    public function test_the_code_goes_on_whatsapp_as_a_seller_code_and_only_its_hash_is_kept(): void
    {
        $this->send('+91 98111 00011')->assertHasNoErrors()->assertSet('step', 'code')->assertSet('sentTo', '9811100011')
            ->assertSee('Sign-in code sent on WhatsApp to')->assertSee('+91 98XXXXXX11')
            ->assertSee('Verify and sign in')->assertSee('Resend code in')->assertSee('Change number')
            ->assertDontSee('by email if WhatsApp')->assertDontSee('Check your email');

        $this->assertCount(1, $this->sentToEngine);
        $this->assertSame('919811100011', $this->sentToEngine[0]['phone']);

        $row = PhoneOtp::query()->sole();
        $this->assertSame(PhoneOtpPurpose::SellerSignIn, $row->purpose);
        $this->assertSame((int) $this->seller->id, (int) $row->user_id);
        $this->assertStringNotContainsString($this->lastCode(), (string) $row->code_hash);
        $this->assertSame(0, WhatsAppMessage::query()->count(), 'a code never enters the outbox or its log');
        Mail::assertNothingSent();
    }

    public function test_the_right_code_opens_the_panel_with_a_new_session(): void
    {
        $screen = $this->send('9811100011');
        $before = session()->getId();

        $screen->set('otp', $this->lastCode())->call('verify')
            ->assertHasNoErrors()->assertRedirect(route('seller.dashboard'));

        $this->assertAuthenticatedAs($this->seller);
        $this->assertNotSame($before, session()->getId());
        $this->assertNotNull(PhoneOtp::query()->sole()->consumed_at);

        // Used once: the same code opens nothing again.
        auth()->logout();
        $screen->set('otp', $this->lastCode())->call('verify')->assertHasErrors('otp')->assertSee('not valid any more');
        $this->assertGuest();
    }

    public function test_an_unregistered_number_is_offered_seller_registration_with_it_filled_in(): void
    {
        $this->send('98111 00099')->assertHasErrors('phone')->assertSet('step', 'phone')->assertSet('notRegistered', true)
            ->assertSee(self::NOT_REGISTERED)->assertSee('Create account')
            ->assertDispatched('crud-focus-invalid', field: 'phone')
            ->call('createAccount')->assertRedirect(route('seller.register'));

        Livewire::test(Register::class)->assertSet('phone', '9811100099')->assertSet('otpSent', false);

        $this->assertSame(0, PhoneOtp::query()->count());
        $this->assertSame([], $this->sentToEngine);
    }

    public function test_registration_opened_by_itself_starts_empty(): void
    {
        Livewire::test(Register::class)->assertSet('phone', '');
    }

    public function test_a_bad_number_and_an_empty_or_short_code_are_refused_on_their_field(): void
    {
        Livewire::test(MobileCodeSignIn::class)->call('sendCode')
            ->assertHasErrors('phone')->assertSee('Enter the mobile number on your account.');
        $this->send('123')->assertHasErrors('phone')->assertSee('Enter a 10-digit mobile number starting with 6, 7, 8 or 9.')
            ->assertDispatched('crud-focus-invalid', field: 'phone');

        $screen = $this->send('9811100011');
        $screen->call('verify')->assertHasErrors('otp')->assertSee('Enter the six-digit code we sent you.')
            ->assertDispatched('crud-focus-invalid', field: 'otp');
        $screen->set('otp', '12')->call('verify')->assertHasErrors('otp')->assertSee('The code is six digits.');
        $this->assertGuest();
    }

    public function test_resend_waits_for_its_countdown_then_for_the_rate_limit_and_kills_the_old_code(): void
    {
        $screen = $this->send('9811100011');
        $old = $this->lastCode();

        $screen->call('resend')->assertHasErrors('phone')->assertSee('before asking for a new code');
        $this->assertCount(1, $this->sentToEngine);

        foreach ([2, 3] as $sent) {
            $this->travel(MobileCodeSignIn::RESEND_AFTER + 1)->seconds();
            $screen->call('resend')->assertHasNoErrors();
            $this->assertCount($sent, $this->sentToEngine);
        }

        // Three codes per number and connection in ten minutes: now that wait shows.
        $this->travel(MobileCodeSignIn::RESEND_AFTER + 1)->seconds();
        $screen->call('resend')->assertHasErrors('phone')->assertSee('Wait about');
        $this->assertCount(3, $this->sentToEngine);

        $new = $this->lastCode();
        if ($old !== $new) {
            $screen->set('otp', $old)->call('verify')->assertHasErrors('otp');
            $this->assertGuest();
        }
        $screen->set('otp', $new)->call('verify')->assertRedirect(route('seller.dashboard'));
    }

    public function test_change_number_goes_back_and_the_new_number_gets_its_own_code(): void
    {
        $second = $this->user('9811100012', UserRole::Seller);

        $this->send('9811100011')->call('changePhone')->assertSet('step', 'phone')->assertSet('sentTo', '')
            ->set('phone', '9811100012')->call('sendCode')->assertSet('sentTo', '9811100012')
            ->set('otp', $this->lastCode())->call('verify')->assertRedirect(route('seller.dashboard'));

        $this->assertAuthenticatedAs($second);
    }

    public function test_when_whatsapp_is_down_the_code_goes_to_the_accounts_email_unsaid(): void
    {
        $this->engineMode = 'qr';

        $this->send('9811100011')->assertHasNoErrors()->assertSee('Sign-in code sent on WhatsApp to');

        $this->assertSame([], $this->sentToEngine);
        Mail::assertSent(LoginOtpMail::class, fn (LoginOtpMail $mail): bool => $mail->hasTo($this->seller->email));
    }

    public function test_the_email_side_signs_in_with_email_and_password_and_is_still_throttled(): void
    {
        Livewire::test(Login::class)->set('via', 'email')->set('login', ' Seller-9811100011@Zooneone.test ')->set('password', 'password')
            ->call('submit')->assertHasNoErrors()->assertRedirect(route('seller.dashboard'));
        $this->assertAuthenticatedAs($this->seller);
        auth()->logout();

        $form = Livewire::test(Login::class)->set('via', 'email')->set('login', $this->seller->email);
        for ($i = 0; $i < 5; $i++) {
            $form->set('password', 'wrong')->call('submit')->assertHasErrors('login')->assertSee('Those credentials do not match our records.');
        }
        $form->set('password', 'password')->call('submit')->assertHasErrors('login')->assertSee('Too many attempts.');
        $this->assertGuest();
    }
}
