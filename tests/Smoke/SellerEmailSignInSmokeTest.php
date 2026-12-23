<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Actions\Auth\RequestEmailOtpAction;
use App\Actions\Auth\VerifyEmailOtpAction;
use App\Enums\EmailOtpPurpose;
use App\Enums\StaffPermission;
use App\Enums\UserRole;
use App\Exceptions\OtpRejectedException;
use App\Mail\LoginOtpMail;
use App\Models\EmailOtp;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Features\SupportTesting\Testable;
use Modules\Seller\Auth\Livewire\EmailCodeSignIn;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Smoke\Concerns\BuildsASellerCatalog;
use Tests\Smoke\Concerns\BuildsSellerStaff;
use Tests\Smoke\Concerns\DrivesSellerEmailSignIn;
use Tests\TestCase;

/**
 * The Email side of /seller/login (owner, 23/12/2026): a mailed code, no
 * password. Mostly about whom and what it refuses.
 *
 *   php artisan test --filter=SellerEmailSignInSmokeTest
 */
final class SellerEmailSignInSmokeTest extends TestCase
{
    use BuildsASellerCatalog;
    use BuildsSellerStaff;
    use DrivesSellerEmailSignIn;
    use RefreshDatabase;

    private const REFUSED = 'That code is wrong or no longer valid.';

    private string $email;

    protected function setUp(): void
    {
        parent::setUp();
        // The app mails after the response; run it inline.
        $this->withoutDefer();
        Mail::fake();
        $this->buildOrderFixture('smoke-seller-email');
        $this->email = $this->owner->email;
    }

    public function test_the_email_side_asks_for_the_address_only(): void
    {
        $this->get(route('seller.login', ['via' => 'email']))->assertOk()
            ->assertSee('id="loginEmail"', false)->assertSee('Send code')
            ->assertDontSee('type="password"', false)->assertDontSee('Forgot password?')
            ->assertDontSee('Send code on WhatsApp');
    }

    public function test_the_mailed_code_opens_the_panel_once_with_a_new_session(): void
    {
        $screen = $this->askByEmail(' '.mb_strtoupper($this->email).' ')->assertHasNoErrors()
            ->assertSet('step', 'code')->assertSet('sentTo', $this->email)->assertSee('Resend code in')->assertSee('Change email');
        $code = $this->mailedLoginCode();
        $row = EmailOtp::query()->sole();

        Mail::assertSent(LoginOtpMail::class, fn (LoginOtpMail $mail): bool => $mail->hasTo($this->email));
        $this->assertSame(EmailOtpPurpose::SellerSignIn, $row->purpose);
        $this->assertTrue(Hash::check($code, (string) $row->code_hash));
        $this->assertStringNotContainsString($code, json_encode($screen->snapshot));

        $before = session()->getId();
        $screen->set('otp', $code)->call('verify')->assertHasNoErrors()->assertRedirect(route('seller.dashboard'));
        $this->assertAuthenticatedAs($this->owner);
        $this->assertNotSame($before, session()->getId());

        auth()->logout();
        $screen->set('otp', $code)->call('verify')->assertHasErrors('otp')->assertSee(self::REFUSED);
        $this->assertGuest();
    }

    public function test_a_wrong_code_is_refused_and_five_kill_the_right_one(): void
    {
        $screen = $this->askByEmail($this->email);

        for ($i = 0; $i < EmailOtp::MAX_ATTEMPTS; $i++) {
            $screen->set('otp', $this->wrongLoginCode())->call('verify')->assertHasErrors('otp')->assertSee(self::REFUSED)
                ->assertDispatched('crud-focus-invalid', field: 'otp');
        }

        $screen->set('otp', $this->mailedLoginCode())->call('verify')->assertHasErrors('otp')->assertNoRedirect();
        $this->assertGuest();
    }

    public function test_an_expired_code_and_a_replaced_code_are_refused(): void
    {
        $screen = $this->askByEmail($this->email);
        $old = $this->mailedLoginCode();
        $screen->call('resend')->assertHasErrors('email')->assertSee('before asking for a new code');

        $this->travel(EmailCodeSignIn::RESEND_AFTER + 1)->seconds();
        $screen->call('resend')->assertHasNoErrors();
        $new = $this->mailedLoginCode();
        if ($old !== $new) {
            $screen->set('otp', $old)->call('verify')->assertHasErrors('otp');
        }

        $this->travel(RequestEmailOtpAction::VALID_MINUTES + 1)->minutes();
        $screen->set('otp', $new)->call('verify')->assertHasErrors('otp')->assertSee(self::REFUSED);
        $this->assertGuest();
    }

    public function test_other_addresses_get_nothing_and_the_screen_reads_the_same(): void
    {
        $this->account('shopper@zooneone.test', UserRole::Customer);
        $this->account('boss@zooneone.test', UserRole::Admin);
        $this->account('blocked@zooneone.test', UserRole::Seller, active: false);
        $this->account('off-staff@zooneone.test', UserRole::SellerStaff, active: false);

        $real = $this->askByEmail($this->email);
        $page = $this->pageOf($real, $this->email);
        $refusal = $real->set('otp', $this->wrongLoginCode())->call('verify')->errors()->first('otp');

        foreach (['nobody', 'shopper', 'boss', 'blocked', 'off-staff'] as $name) {
            $screen = $this->askByEmail($name.'@zooneone.test')->assertHasNoErrors();
            $this->assertSame($page, $this->pageOf($screen, $name.'@zooneone.test'));
            $this->assertSame($refusal, $screen->set('otp', '123456')->call('verify')->errors()->first('otp'));
        }

        Mail::assertSentCount(1);
        $this->assertSame(1, EmailOtp::query()->count());
        $this->assertGuest();
    }

    public function test_customer_and_seller_codes_never_cross(): void
    {
        // The code of the account's customer days opens nothing once it is a seller's, and the reverse.
        foreach ([[UserRole::Customer, EmailOtpPurpose::SignIn, UserRole::Seller, EmailOtpPurpose::SellerSignIn],
            [UserRole::Seller, EmailOtpPurpose::SellerSignIn, UserRole::Customer, EmailOtpPurpose::SignIn]] as $i => [$role, $sentFor, $newRole, $usedFor]) {
            $user = $this->account("cross{$i}@zooneone.test", $role);
            app(RequestEmailOtpAction::class)->handle($user->email, null, $sentFor);
            $code = $this->mailedLoginCode();
            $user->forceFill(['role' => $newRole])->save();

            foreach ([$usedFor, $sentFor] as $purpose) {
                try {
                    app(VerifyEmailOtpAction::class)->handle($user->email, $code, $purpose);
                    $this->fail('The code crossed over.');
                } catch (OtpRejectedException) {
                    $this->addToAssertionCount(1);
                }
            }
        }

        // A customer's address asks for nothing at the seller door, a seller's nothing at the shop's.
        $sent = EmailOtp::query()->count();
        app(RequestEmailOtpAction::class)->handle($this->email);
        $this->assertSame($sent, EmailOtp::query()->count());
    }

    public function test_an_account_switched_off_after_asking_is_refused(): void
    {
        $screen = $this->askByEmail($this->email);
        $this->owner->update(['is_active' => false]);

        $screen->set('otp', $this->mailedLoginCode())->call('verify')->assertHasErrors('email')
            ->assertSee('That account cannot be signed in to.')->assertNoRedirect();
        $this->assertGuest();
    }

    public function test_staff_sign_in_but_not_once_their_owner_is_off(): void
    {
        $staff = $this->makeStaff([StaffPermission::Orders]);

        $this->signInByEmail($staff->user->email)->assertRedirect(route('seller.dashboard'));
        $this->assertAuthenticatedAs($staff->user);
        $this->get(route('seller.dashboard'))->assertOk();
        $this->get(route('seller.item.index'))->assertForbidden();
        auth()->logout();

        $this->owner->update(['is_active' => false]);
        $this->signInByEmail($staff->user->email);
        $this->get(route('seller.dashboard'))->assertRedirect(route('seller.login'));
        $this->assertGuest();
        $this->get(route('seller.login', ['via' => 'email']))
            ->assertSee('role="alert">That account cannot use the seller panel.</div>', false);
    }

    public function test_only_a_listed_address_takes_the_fixed_code(): void
    {
        config(['login_otp.test_emails' => [$this->email], 'login_otp.test_code' => '123456']);
        $this->askByEmail($this->email)->set('otp', '123456')->call('verify')->assertRedirect(route('seller.dashboard'));
        $this->assertAuthenticatedAs($this->owner);
        Mail::assertNothingSent();
        auth()->logout();

        $this->account('other@zooneone.test', UserRole::Seller);
        $screen = $this->askByEmail('other@zooneone.test');
        $this->assertNotSame('123456', $this->mailedLoginCode(), 'one in a million: run it again');
        $screen->set('otp', '123456')->call('verify')->assertHasErrors('otp')->assertNoRedirect();
        $this->assertGuest();
    }

    /** @return array<string, array{0: string}> */
    public static function addresses(): array
    {
        return ['a seller' => ['seller'], 'nobody' => ['nobody']];
    }

    #[DataProvider('addresses')]
    public function test_sending_and_entering_are_limited_for_any_address(string $who): void
    {
        $email = $who === 'seller' ? $this->email : 'nobody@zooneone.test';

        for ($i = 0; $i < 3; $i++) {
            $screen = $this->askByEmail($email)->assertHasNoErrors();
        }
        $this->askByEmail($email)->assertHasErrors('email')->assertSee('Too many attempts')->assertSet('step', 'email')
            ->assertDispatched('crud-focus-invalid', field: 'email');

        for ($i = 0; $i < 10; $i++) {
            $screen->set('otp', '000000')->call('verify')->assertSee(self::REFUSED);
        }
        $screen->set('otp', '000000')->call('verify')->assertHasErrors('otp')->assertSee('Too many attempts');
        $this->assertGuest();
    }

    public function test_one_connection_cannot_work_through_a_list_of_addresses(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $this->askByEmail("nobody{$i}@zooneone.test")->assertHasNoErrors();
        }

        $this->askByEmail($this->email)->assertHasErrors('email')->assertSee('Too many attempts');
        Mail::assertNothingSent();
    }

    public function test_bad_input_is_refused_on_its_field(): void
    {
        $this->askByEmail('')->assertHasErrors('email')->assertSee('Enter the email address you registered with.')
            ->assertDispatched('crud-focus-invalid', field: 'email');
        $this->askByEmail('9811100011')->assertHasErrors('email')->assertSee('That does not look like a valid email address.');

        $screen = $this->askByEmail($this->email);
        $screen->call('verify')->assertHasErrors('otp')->assertSee('Enter the six-digit code from your email.')
            ->assertDispatched('crud-focus-invalid', field: 'otp');
        $screen->set('otp', '12')->call('verify')->assertHasErrors('otp')->assertSee('The code is six digits.');
    }

    public function test_the_code_only_opens_the_address_it_was_sent_to(): void
    {
        $this->account('second@zooneone.test', UserRole::Seller);

        $this->askByEmail($this->email)->set('email', 'second@zooneone.test')->set('otp', $this->mailedLoginCode())->call('verify');
        $this->assertAuthenticatedAs($this->owner);

        $this->expectException(CannotUpdateLockedPropertyException::class);
        $this->askByEmail($this->email)->set('sentTo', 'second@zooneone.test');
    }

    private function account(string $email, UserRole $role, bool $active = true): User
    {
        return User::query()->create([
            'name' => 'Smoke Person', 'email' => $email, 'password' => 'password', 'role' => $role, 'is_active' => $active,
        ]);
    }

    /** What the visitor sees, without the typed address. */
    private function pageOf(Testable $screen, string $email): string
    {
        return str_replace($email, '', strip_tags($screen->html()));
    }
}
