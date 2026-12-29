<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Actions\Auth\RequestEmailOtpAction;
use App\Actions\Auth\VerifyEmailOtpAction;
use App\Enums\UserRole;
use App\Exceptions\OtpRejectedException;
use App\Mail\LoginOtpMail;
use App\Models\EmailOtp;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Livewire;
use Modules\Customer\Account\Livewire\OtpLogin;
use Tests\TestCase;

/**
 * Signing in with a code mailed to the address — the cheap answer to the
 * question Firebase SMS was being asked.
 *
 *   php artisan test --testsuite=Smoke
 *
 * The tests that matter most here are the negative ones. A code login is only
 * as good as what it refuses, so most of this file is about enumeration, brute
 * force, replay and expiry rather than the happy path.
 */
final class EmailOtpLoginSmokeTest extends TestCase
{
    use RefreshDatabase;

    private User $customer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->customer = User::query()->create([
            'name' => 'Smoke Shopper',
            'email' => 'shopper@zooneone.test',
            'password' => 'password',
            'role' => UserRole::Customer,
            'is_active' => true,
        ]);
    }

    public function test_the_old_code_address_opens_the_email_side_of_sign_in(): void
    {
        $this->get(route('customer.login.code'))->assertRedirect('/login?via=email');
        $this->get('/login?via=email')->assertOk()->assertSee('Email me a code')
            ->assertSee('Sign in with your email address. We send you a code by email.');
    }

    public function test_a_signed_in_customer_is_kept_off_the_code_screen(): void
    {
        $this->actingAs($this->customer)
            ->get(route('customer.login.code'))
            ->assertRedirect();
    }

    public function test_a_request_stores_a_hash_and_never_the_code(): void
    {
        Mail::fake();

        app(RequestEmailOtpAction::class)->handle('shopper@zooneone.test', '127.0.0.1');

        $row = EmailOtp::query()->sole();

        $this->assertSame('shopper@zooneone.test', $row->email);
        $this->assertSame(0, $row->attempts);
        $this->assertNull($row->consumed_at);
        $this->assertTrue($row->expires_at->isFuture());

        // The stored value must not be a six-digit number in any form.
        $this->assertNotEmpty($row->code_hash);
        $this->assertDoesNotMatchRegularExpression('/^\d{6}$/', (string) $row->code_hash);

        Mail::assertSent(LoginOtpMail::class);
    }

    public function test_an_unknown_address_writes_no_row_and_sends_nothing(): void
    {
        Mail::fake();

        app(RequestEmailOtpAction::class)->handle('nobody@zooneone.test');

        $this->assertSame(0, EmailOtp::query()->count());
        Mail::assertNothingSent();
    }

    /**
     * While no SMTP account is configured, named test addresses take a
     * standing code so the storefront can still be signed into. The allowlist
     * is the whole safety property, so this pins both halves of it.
     */
    public function test_an_allowlisted_address_takes_the_standing_code(): void
    {
        Mail::fake();
        config(['login_otp.test_emails' => ['shopper@zooneone.test'], 'login_otp.test_code' => '123456']);

        app(RequestEmailOtpAction::class)->handle('shopper@zooneone.test');

        // Still hashed, still expiring, still single use — only the digits are known.
        $row = EmailOtp::query()->sole();
        $this->assertTrue(Hash::check('123456', (string) $row->code_hash));
        $this->assertTrue($row->expires_at->isFuture());

        // No mailbox is waiting for a code the account already knows.
        Mail::assertNothingSent();

        $this->assertSame(
            $this->customer->id,
            app(VerifyEmailOtpAction::class)->handle('shopper@zooneone.test', '123456')->id,
        );
    }

    public function test_an_address_off_the_allowlist_still_gets_a_random_code(): void
    {
        Mail::fake();
        config(['login_otp.test_emails' => ['someone-else@zooneone.test'], 'login_otp.test_code' => '123456']);

        app(RequestEmailOtpAction::class)->handle('shopper@zooneone.test');

        $this->assertFalse(Hash::check('123456', (string) EmailOtp::query()->sole()->code_hash));

        $this->expectException(OtpRejectedException::class);
        app(VerifyEmailOtpAction::class)->handle('shopper@zooneone.test', '123456');
    }

    public function test_the_standing_code_is_off_when_the_allowlist_is_empty(): void
    {
        Mail::fake();
        config(['login_otp.test_emails' => [], 'login_otp.test_code' => '123456']);

        app(RequestEmailOtpAction::class)->handle('shopper@zooneone.test');

        $this->assertFalse(Hash::check('123456', (string) EmailOtp::query()->sole()->code_hash));
        Mail::assertSent(LoginOtpMail::class);
    }

    public function test_a_seller_address_cannot_be_mailed_a_storefront_code(): void
    {
        Mail::fake();

        User::query()->create([
            'name' => 'Smoke Seller',
            'email' => 'seller@zooneone.test',
            'password' => 'password',
            'role' => UserRole::Seller,
            'is_active' => true,
        ]);

        app(RequestEmailOtpAction::class)->handle('seller@zooneone.test');

        $this->assertSame(0, EmailOtp::query()->count());
        Mail::assertNothingSent();
    }

    public function test_a_deactivated_customer_gets_no_code(): void
    {
        Mail::fake();

        $this->customer->forceFill(['is_active' => false])->save();

        app(RequestEmailOtpAction::class)->handle('shopper@zooneone.test');

        $this->assertSame(0, EmailOtp::query()->count());
        Mail::assertNothingSent();
    }

    public function test_the_screen_says_the_same_thing_for_a_real_and_a_fake_address(): void
    {
        Mail::fake();

        $real = Livewire::test(OtpLogin::class)
            ->set('email', 'shopper@zooneone.test')
            ->call('sendCode')
            ->assertHasNoErrors()
            ->assertSet('step', 'code');

        RateLimiter::clear('otp-request:fake@zooneone.test|127.0.0.1');

        $fake = Livewire::test(OtpLogin::class)
            ->set('email', 'fake@zooneone.test')
            ->call('sendCode')
            ->assertHasNoErrors()
            ->assertSet('step', 'code');

        // Same step, same absence of errors: the form is not an oracle for
        // which addresses have accounts.
        $this->assertSame($real->get('step'), $fake->get('step'));
    }

    public function test_a_correct_code_signs_the_customer_in(): void
    {
        $code = $this->issueCode();

        Livewire::test(OtpLogin::class)
            ->set('step', 'code')
            ->set('email', 'shopper@zooneone.test')
            ->set('code', $code)
            ->call('verify')
            ->assertHasNoErrors()
            ->assertRedirect(route('customer.home'));

        $this->assertAuthenticatedAs($this->customer);
    }

    public function test_a_code_cannot_be_used_twice(): void
    {
        $code = $this->issueCode();
        $verify = app(VerifyEmailOtpAction::class);

        $verify->handle('shopper@zooneone.test', $code);

        $this->expectException(OtpRejectedException::class);
        $verify->handle('shopper@zooneone.test', $code);
    }

    public function test_an_expired_code_is_refused(): void
    {
        $code = $this->issueCode();

        EmailOtp::query()->sole()->forceFill([
            'expires_at' => Carbon::now()->subMinute(),
        ])->save();

        $this->expectException(OtpRejectedException::class);
        app(VerifyEmailOtpAction::class)->handle('shopper@zooneone.test', $code);
    }

    public function test_five_wrong_guesses_kill_the_code_even_when_the_sixth_is_right(): void
    {
        $code = $this->issueCode();
        $verify = app(VerifyEmailOtpAction::class);

        for ($attempt = 1; $attempt <= EmailOtp::MAX_ATTEMPTS; $attempt++) {
            try {
                $verify->handle('shopper@zooneone.test', $code === '000000' ? '111111' : '000000');
            } catch (OtpRejectedException) {
                // Expected — the point is the counter, not the message.
            }
        }

        $this->assertSame(EmailOtp::MAX_ATTEMPTS, EmailOtp::query()->sole()->attempts);

        $this->expectException(OtpRejectedException::class);
        $verify->handle('shopper@zooneone.test', $code);
    }

    public function test_asking_for_a_new_code_cancels_the_old_one(): void
    {
        Mail::fake();

        $first = $this->issueCode();
        app(RequestEmailOtpAction::class)->handle('shopper@zooneone.test');

        $this->assertSame(2, EmailOtp::query()->count());
        $this->assertSame(1, EmailOtp::query()->whereNull('consumed_at')->count());

        $this->expectException(OtpRejectedException::class);
        app(VerifyEmailOtpAction::class)->handle('shopper@zooneone.test', $first);
    }

    public function test_requesting_codes_is_throttled(): void
    {
        Mail::fake();

        $component = Livewire::test(OtpLogin::class)->set('email', 'shopper@zooneone.test');

        // Three are allowed; the fourth is the mail bomb this stops.
        $component->call('sendCode')->call('sendCode')->call('sendCode')->assertHasNoErrors();

        $component->call('sendCode')->assertHasErrors(['email']);
    }

    public function test_the_prune_command_drops_expired_codes_and_keeps_live_ones(): void
    {
        $this->issueCode();

        EmailOtp::query()->create([
            'email' => 'shopper@zooneone.test',
            'code_hash' => Hash::make('999999'),
            'expires_at' => Carbon::now()->subHour(),
        ]);

        $this->artisan('otp:prune')->assertSuccessful();

        $this->assertSame(1, EmailOtp::query()->count());
        $this->assertTrue(EmailOtp::query()->sole()->expires_at->isFuture());
    }

    public function test_the_code_field_rejects_anything_but_six_digits(): void
    {
        Livewire::test(OtpLogin::class)
            ->set('step', 'code')
            ->set('email', 'shopper@zooneone.test')
            ->set('code', '12ab')
            ->call('verify')
            ->assertHasErrors(['code']);
    }

    /**
     * Issues a real code and returns the plaintext, which the app deliberately
     * never stores — so it is recovered the only way a test can: by generating
     * it here and writing the row the Action would have written.
     */
    private function issueCode(): string
    {
        $code = '473812';

        EmailOtp::query()->create([
            'email' => 'shopper@zooneone.test',
            'code_hash' => Hash::make($code),
            'expires_at' => Carbon::now()->addMinutes(RequestEmailOtpAction::VALID_MINUTES),
            'requested_ip' => '127.0.0.1',
        ]);

        return $code;
    }
}
