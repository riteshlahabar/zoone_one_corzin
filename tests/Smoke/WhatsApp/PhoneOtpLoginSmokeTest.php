<?php

declare(strict_types=1);

namespace Tests\Smoke\WhatsApp;

use App\Actions\Auth\RequestPhoneOtpAction;
use App\Actions\Auth\VerifyPhoneOtpAction;
use App\Enums\PhoneCodeOutcome;
use App\Enums\UserRole;
use App\Exceptions\OtpRejectedException;
use App\Mail\LoginOtpMail;
use App\Models\PhoneOtp;
use App\Models\User;
use App\Models\WhatsAppMessage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Modules\Customer\Account\Livewire\MobileCodeSignIn;
use RuntimeException;
use Tests\Smoke\WhatsApp\Concerns\FakesWhatsAppEngine;
use Tests\TestCase;

/**
 * Sign in with a code sent on WhatsApp and to the account's email.
 * Mostly about what it refuses: guessing, replay, logging, panel accounts.
 * An unregistered number is told so (owner, 22/12/2026), under rate limits.
 *
 *   php artisan test --filter=PhoneOtpLoginSmokeTest
 */
final class PhoneOtpLoginSmokeTest extends TestCase
{
    use FakesWhatsAppEngine;
    use RefreshDatabase;

    private User $customer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->fakeEngine();
        Mail::fake();
        // The email goes after the response; run it inline.
        $this->withoutDefer();
        $this->customer = User::query()->create([
            'name' => 'Phone Shopper', 'email' => 'phone-shopper@zooneone.test', 'phone' => '9811100011',
            'password' => 'password', 'role' => UserRole::Customer, 'is_active' => true,
        ]);
    }

    public function test_the_sign_in_tab_asks_for_the_mobile_first_and_the_old_address_leads_there(): void
    {
        $this->get(route('customer.login'))->assertOk()
            ->assertSeeInOrder(['Mobile number', 'Email', 'Send code on WhatsApp'])
            ->assertDontSee('id="login-email"', false);
        $this->get(route('customer.login.whatsapp'))->assertRedirect('/login');
    }

    public function test_the_code_goes_on_whatsapp_and_by_email_and_only_its_hash_is_kept(): void
    {
        app(RequestPhoneOtpAction::class)->handle('+91 98111 00011', '127.0.0.1');

        $this->assertCount(1, $this->sentToEngine);
        $this->assertSame('919811100011', $this->sentToEngine[0]['phone']);
        preg_match('/\b(\d{6})\b/', $this->sentToEngine[0]['message'], $m);
        $code = $m[1];

        $row = PhoneOtp::query()->sole();
        $this->assertNotSame($code, $row->code_hash);
        $this->assertStringNotContainsString($code, (string) $row->code_hash);
        $this->assertSame(0, WhatsAppMessage::query()->count(), 'a code never enters the outbox or its log');
        Mail::assertSent(LoginOtpMail::class, 1);
        Mail::assertSent(LoginOtpMail::class, fn (LoginOtpMail $mail): bool => $mail->hasTo('phone-shopper@zooneone.test')
            && $mail->content()->with['text'] === $this->sentToEngine[0]['message']);

        $this->assertTrue(app(VerifyPhoneOtpAction::class)->handle('9811100011', $code)->is($this->customer));

        $this->expectException(OtpRejectedException::class);
        app(VerifyPhoneOtpAction::class)->handle('9811100011', $code);
    }

    public function test_when_whatsapp_is_down_the_code_still_goes_by_email(): void
    {
        $this->engineMode = 'qr';

        app(RequestPhoneOtpAction::class)->handle('9811100011', '127.0.0.1');

        $this->assertSame([], $this->sentToEngine);
        Mail::assertSent(LoginOtpMail::class, fn (LoginOtpMail $mail): bool => $mail->hasTo('phone-shopper@zooneone.test'));
    }

    /** A failed email stops nothing, and its log line has no code, number or address. */
    public function test_when_the_email_fails_whatsapp_still_carries_the_code_and_the_log_gives_nothing_away(): void
    {
        Mail::shouldReceive('to')->once()->andThrow(new RuntimeException('550 phone-shopper@zooneone.test refused'));
        $logged = [];
        Log::listen(function (MessageLogged $line) use (&$logged): void {
            $logged[] = $line->message.json_encode($line->context);
        });

        Livewire::test(MobileCodeSignIn::class)->set('phone', '9811100011')->call('sendCode')
            ->assertHasNoErrors()->assertSet('step', 'code');

        $this->assertCount(1, $this->sentToEngine);
        $this->assertCount(1, $logged);
        $this->assertStringContainsString('could not be sent by email', $logged[0]);

        foreach ([substr($this->sentToEngine[0]['message'], 0, 6), '9811100011', 'phone-shopper'] as $private) {
            $this->assertStringNotContainsString($private, $logged[0]);
        }
    }

    public function test_unknown_shared_and_seller_numbers_get_nothing(): void
    {
        User::query()->create([
            'name' => 'Seller', 'email' => 's@zooneone.test', 'phone' => '9811100022',
            'password' => 'password', 'role' => UserRole::Seller, 'is_active' => true,
        ]);
        foreach (['a', 'b'] as $who) {
            User::query()->create([
                'name' => $who, 'email' => "{$who}@zooneone.test", 'phone' => '9811100033',
                'password' => 'password', 'role' => UserRole::Customer, 'is_active' => true,
            ]);
        }

        $outcomes = [];
        foreach (['9811100099', '9811100022', '9811100033'] as $phone) {
            $outcomes[] = app(RequestPhoneOtpAction::class)->handle($phone, '127.0.0.1');
        }

        // A seller's number reads exactly like a number nobody has.
        $this->assertSame([PhoneCodeOutcome::NotRegistered, PhoneCodeOutcome::NotRegistered, PhoneCodeOutcome::SharedNumber], $outcomes);

        $this->assertSame(0, PhoneOtp::query()->count());
        $this->assertSame([], $this->sentToEngine);
        Mail::assertNothingSent();
    }

    public function test_five_wrong_guesses_kill_the_code(): void
    {
        app(RequestPhoneOtpAction::class)->handle('9811100011', '127.0.0.1');
        preg_match('/\b(\d{6})\b/', $this->sentToEngine[0]['message'], $m);
        $wrong = $m[1] === '000000' ? '111111' : '000000';

        for ($i = 0; $i < 5; $i++) {
            try {
                app(VerifyPhoneOtpAction::class)->handle('9811100011', $wrong);
            } catch (OtpRejectedException) {
            }
        }

        $this->expectExceptionMessage('Too many wrong codes');
        app(VerifyPhoneOtpAction::class)->handle('9811100011', $m[1]);
    }

    public function test_the_screen_sends_to_a_customer_and_turns_an_unknown_number_to_create_account(): void
    {
        Livewire::test(MobileCodeSignIn::class)
            ->set('phone', '9811100011')->call('sendCode')
            ->assertHasNoErrors()->assertSet('step', 'code')
            ->assertSee('Sign-in code sent on WhatsApp to')->assertSee('+91 98XXXXXX11')
            // The email-fallback wording is hidden on the owner's request.
            ->assertDontSee('it goes to the email address')
            ->assertDontSee('or by email if WhatsApp')
            ->assertDontSee('Check your email');

        Livewire::test(MobileCodeSignIn::class)
            ->set('phone', '9811100099')->call('sendCode')
            ->assertHasErrors('phone')->assertSet('step', 'phone')->assertSet('notRegistered', true)
            ->assertSee('This number is not registered. Please create an account first.')
            ->assertSee('Create account');
        $this->assertCount(1, $this->sentToEngine);

        $screen = Livewire::test(MobileCodeSignIn::class)->set('phone', '9811100011');
        $screen->call('sendCode')->call('sendCode');
        $screen->call('sendCode')->assertHasErrors('phone');

        Livewire::test(MobileCodeSignIn::class)->set('phone', '123')->call('sendCode')->assertHasErrors('phone');
    }

    public function test_resend_waits_for_its_countdown_and_then_for_the_rate_limit(): void
    {
        $screen = Livewire::test(MobileCodeSignIn::class)->set('phone', '9811100011')->call('sendCode');
        $this->assertSame(MobileCodeSignIn::RESEND_AFTER, $screen->instance()->resendIn());

        $screen->call('resend')->assertHasErrors('phone')->assertSee('before asking for a new code');
        $this->assertCount(1, $this->sentToEngine);

        foreach ([2, 3] as $sent) {
            $this->travel(MobileCodeSignIn::RESEND_AFTER + 1)->seconds();
            $screen->call('resend')->assertHasNoErrors();
            $this->assertCount($sent, $this->sentToEngine);
        }

        // Three codes per number and connection in ten minutes: the countdown now shows that wait.
        $this->travel(MobileCodeSignIn::RESEND_AFTER + 1)->seconds();
        $this->assertGreaterThan(60, $screen->instance()->resendIn());
        $screen->call('resend')->assertHasErrors('phone')->assertSee('Wait about');
        $this->assertCount(3, $this->sentToEngine);
    }

    public function test_guessing_codes_on_the_screen_is_stopped(): void
    {
        $screen = Livewire::test(MobileCodeSignIn::class)->set('phone', '9811100011')->call('sendCode');
        preg_match('/\b(\d{6})\b/', $this->sentToEngine[0]['message'], $m);
        $wrong = $m[1] === '000000' ? '111111' : '000000';

        $screen->set('code', $wrong)->call('verify')->assertHasErrors('code')->assertSee('4 more tries');

        for ($i = 0; $i < 9; $i++) {
            $screen->set('code', $wrong)->call('verify');
        }

        $screen->set('code', $m[1])->call('verify')->assertHasErrors('code')->assertSee('Too many attempts');
        $this->assertGuest();
    }

    public function test_when_whatsapp_is_down_the_screen_says_the_same_and_the_code_is_emailed(): void
    {
        $this->engineMode = 'qr';

        Livewire::test(MobileCodeSignIn::class)->set('phone', '9811100011')->call('sendCode')
            ->assertHasNoErrors()->assertSee('Sign-in code sent on WhatsApp to');

        Mail::assertSent(LoginOtpMail::class, fn (LoginOtpMail $mail): bool => $mail->hasTo('phone-shopper@zooneone.test'));
    }

    public function test_the_screen_signs_the_customer_in(): void
    {
        $screen = Livewire::test(MobileCodeSignIn::class)->set('phone', '9811100011')->call('sendCode');
        preg_match('/\b(\d{6})\b/', $this->sentToEngine[0]['message'], $m);

        $screen->set('code', $m[1])->call('verify')->assertHasNoErrors()->assertRedirect();
        $this->assertAuthenticatedAs($this->customer);
    }
}
