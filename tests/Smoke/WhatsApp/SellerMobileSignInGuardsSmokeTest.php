<?php

declare(strict_types=1);

namespace Tests\Smoke\WhatsApp;

use App\Actions\Auth\RequestRegisterPhoneOtpAction;
use App\Actions\Auth\VerifyPhoneOtpAction;
use App\Actions\SellerStaff\DeleteStaffAction;
use App\Enums\PhoneOtpPurpose;
use App\Enums\SellerStatus;
use App\Enums\StaffPermission;
use App\Enums\UserRole;
use App\Exceptions\OtpRejectedException;
use App\Models\PhoneOtp;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use Modules\Customer\Account\Livewire\MobileCodeSignIn as CustomerMobileCodeSignIn;
use Modules\Seller\Auth\Livewire\Login;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Smoke\Concerns\BuildsASellerCatalog;
use Tests\Smoke\Concerns\BuildsSellerStaff;
use Tests\Smoke\WhatsApp\Concerns\DrivesSellerMobileSignIn;
use Tests\Smoke\WhatsApp\Concerns\FakesWhatsAppEngine;
use Tests\TestCase;

/**
 * Whom the seller login's WhatsApp code keeps out: customers, admins, codes
 * sent for anything else, guessing, switched-off logins. And that the store
 * rules after signing in are the same as after a password.
 *
 *   php artisan test --filter=SellerMobileSignInGuardsSmokeTest
 */
final class SellerMobileSignInGuardsSmokeTest extends TestCase
{
    use BuildsASellerCatalog;
    use BuildsSellerStaff;
    use DrivesSellerMobileSignIn;
    use FakesWhatsAppEngine;
    use RefreshDatabase;

    private const PHONE = '9811100011';

    protected function setUp(): void
    {
        parent::setUp();
        $this->fakeEngine();
        Mail::fake();
        $this->buildOrderFixture('smoke-seller-code');
        $this->owner->update(['phone' => self::PHONE]);
        $this->sentToEngine = [];
    }

    public function test_customer_and_admin_numbers_read_like_unknown_ones_and_get_nothing(): void
    {
        $this->user('9811100022', UserRole::Customer);
        $this->user('9811100033', UserRole::Admin);

        foreach (['9811100022', '9811100033'] as $phone) {
            $this->send($phone)->assertHasErrors('phone')->assertSet('step', 'phone')->assertSee(self::NOT_REGISTERED);
        }

        $this->assertSame(0, PhoneOtp::query()->count());
        $this->assertSame([], $this->sentToEngine);
        Mail::assertNothingSent();
        $this->assertGuest();
    }

    public function test_customer_and_seller_codes_for_one_number_never_cross(): void
    {
        $customer = $this->user(self::PHONE, UserRole::Customer);

        $shop = Livewire::test(CustomerMobileCodeSignIn::class)->set('phone', self::PHONE)->call('sendCode')->assertSet('step', 'code');
        $customerCode = $this->lastCode();
        $panel = $this->send(self::PHONE)->assertSet('step', 'code');
        $sellerCode = $this->lastCode();

        $this->assertSame([PhoneOtpPurpose::SignIn, PhoneOtpPurpose::SellerSignIn], PhoneOtp::query()->orderBy('id')->get()->pluck('purpose')->all());
        $this->assertNotSame($customerCode, $sellerCode, 'one in a million: run it again');

        $panel->set('otp', $customerCode)->call('verify')->assertHasErrors('otp')->assertNoRedirect();
        $this->assertGuest();
        $shop->set('code', $sellerCode)->call('verify')->assertHasErrors('code')->assertNoRedirect();
        $this->assertGuest();

        // Neither send cancelled the other, and each opens its own account only.
        $panel->set('otp', $sellerCode)->call('verify')->assertRedirect(route('seller.dashboard'));
        $this->assertAuthenticatedAs($this->owner);
        auth()->logout();
        $shop->set('code', $customerCode)->call('verify')->assertHasNoErrors()->assertRedirect();
        $this->assertAuthenticatedAs($customer);
    }

    public function test_sign_up_codes_do_not_sign_a_seller_in(): void
    {
        $screen = $this->send(self::PHONE);
        $right = $this->lastCode();

        foreach ([PhoneOtpPurpose::Register, PhoneOtpPurpose::SellerRegister] as $purpose) {
            app(RequestRegisterPhoneOtpAction::class)->handle(self::PHONE, 'x@zooneone.test', '127.0.0.1', $purpose);
            $signUp = $this->lastCode();

            if ($signUp !== $right) {
                $screen->set('otp', $signUp)->call('verify')->assertHasErrors('otp');
            }

            // Even checked under its own purpose, a sign-up code names nobody to sign in.
            try {
                app(VerifyPhoneOtpAction::class)->handle(self::PHONE, $signUp, $purpose);
                $this->fail('A sign-up code must not sign anyone in.');
            } catch (OtpRejectedException) {
                // expected
            }
        }

        $this->assertGuest();
    }

    public function test_an_account_that_stopped_being_a_seller_or_moved_number_is_refused(): void
    {
        foreach ([['role' => UserRole::Customer], ['phone' => '9811100077'], ['is_active' => false]] as $change) {
            $user = $this->user('9811100044', UserRole::Seller);
            $screen = $this->send('9811100044')->assertSet('step', 'code');
            $user->forceFill($change)->save();

            $screen->set('otp', $this->lastCode())->call('verify')->assertHasErrors('phone')
                ->assertSee('That account cannot be signed in to.');
            $this->assertGuest();
            $user->delete();
        }
    }

    public function test_a_switched_off_seller_and_a_shared_number_are_told_so_and_get_no_code(): void
    {
        $this->user('9811100044', UserRole::Seller, active: false);
        $this->send('9811100044')->assertSet('step', 'phone')->assertSet('notRegistered', false)
            ->assertSee('This account is switched off. Please contact support.')->assertDontSee('Create account');

        User::query()->create(['name' => 'Twin', 'email' => 'twin@zooneone.test', 'phone' => self::PHONE, 'password' => 'password', 'role' => UserRole::SellerStaff, 'is_active' => true]);
        $this->send(self::PHONE)->assertSet('step', 'phone')->assertSee('This number is on more than one account. Please sign in with your email.');

        $this->assertSame([], $this->sentToEngine);
        $this->assertSame(0, PhoneOtp::query()->count());
    }

    /** @return array<string, array{0: SellerStatus}> */
    public static function statuses(): array
    {
        return array_combine(SellerStatus::values(), array_map(fn (SellerStatus $s): array => [$s], SellerStatus::cases()));
    }

    #[DataProvider('statuses')]
    public function test_a_code_opens_exactly_what_a_password_opens(SellerStatus $status): void
    {
        $this->store->account->forceFill(['status' => $status->value])->save();

        Livewire::test(Login::class)->set('via', 'email')->set('login', $this->owner->email)->set('password', 'password')->call('submit')
            ->assertRedirect(route('seller.dashboard'));
        $byPassword = $this->get(route('seller.dashboard'));
        $this->post(route('seller.logout'))->assertRedirect(route('seller.login'));
        $this->assertGuest();

        $this->signInByCode(self::PHONE)->assertHasNoErrors()->assertRedirect(route('seller.dashboard'));
        $byCode = $this->get(route('seller.dashboard'));

        $this->assertSame($byPassword->getStatusCode(), $byCode->getStatusCode());
        $this->assertSame($byPassword->headers->get('Location'), $byCode->headers->get('Location'));
        $this->assertAuthenticatedAs($this->owner);
    }

    public function test_staff_sign_in_by_code_but_not_once_their_owner_is_off(): void
    {
        $staff = $this->makeStaff([StaffPermission::Orders]);

        $this->signInByCode($staff->user->phone)->assertRedirect(route('seller.dashboard'));
        $this->assertAuthenticatedAs($staff->user);
        $this->get(route('seller.dashboard'))->assertOk();
        $this->get(route('seller.item.index'))->assertForbidden();
        auth()->logout();

        $this->owner->update(['is_active' => false]);
        $this->signInByCode($staff->user->phone);
        $this->get(route('seller.dashboard'))->assertRedirect(route('seller.login'));
        $this->assertGuest();
        // The refusal shows on the Mobile side, where the page opens (the snapshot alone does not count).
        $this->get(route('seller.login'))->assertSee('role="alert">That account cannot use the seller panel.</div>', false);
    }

    public function test_a_staff_user_who_signed_in_by_code_can_still_be_deleted(): void
    {
        $staff = $this->makeStaff([StaffPermission::Orders]);
        $this->signInByCode($staff->user->phone);
        auth()->logout();

        app(DeleteStaffAction::class)->handle($staff, $this->store->account, $this->owner);

        $this->assertModelMissing($staff->user);
        $this->assertSame(0, PhoneOtp::query()->count());
    }

    public function test_guessing_is_stopped_and_an_expired_code_is_refused(): void
    {
        $screen = $this->send(self::PHONE);
        $code = $this->lastCode();

        $screen->set('otp', $this->other($code))->call('verify')->assertHasErrors('otp')->assertSee('4 more tries')
            ->assertDispatched('crud-focus-invalid', field: 'otp');
        for ($i = 0; $i < 4; $i++) {
            $screen->set('otp', $this->other($code))->call('verify');
        }
        $screen->set('otp', $code)->call('verify')->assertHasErrors('otp')->assertSee('Too many wrong codes');
        for ($i = 0; $i < 4; $i++) {
            $screen->set('otp', $this->other($code))->call('verify');
        }
        $screen->set('otp', $code)->call('verify')->assertHasErrors('otp')->assertSee('Too many attempts');

        $this->travel(11)->minutes();
        $late = $this->send(self::PHONE);
        $this->travel(11)->minutes();
        $late->set('otp', $this->lastCode())->call('verify')->assertHasErrors('otp')->assertSee('That code has expired');
        $this->assertGuest();
    }

    public function test_lookups_are_limited_and_share_the_customer_budget(): void
    {
        // Three for one number and connection, whichever login asks.
        $this->user(self::PHONE, UserRole::Customer);
        Livewire::test(CustomerMobileCodeSignIn::class)->set('phone', self::PHONE)->call('sendCode')->assertHasNoErrors();
        $this->send(self::PHONE)->assertHasNoErrors();
        $this->send(self::PHONE)->assertHasNoErrors();
        $this->send(self::PHONE)->assertHasErrors('phone')->assertSee('Too many attempts');

        // Ten lookups an hour from one connection, unknown numbers included.
        for ($i = 0; $i < 7; $i++) {
            $this->send('982220000'.$i)->assertSee(self::NOT_REGISTERED);
        }
        $this->send('9822200008')->assertHasErrors('phone')->assertSee('Too many attempts')->assertDontSee(self::NOT_REGISTERED);
        $this->assertCount(3, $this->sentToEngine);
    }

    public function test_a_code_only_opens_the_account_it_was_sent_for(): void
    {
        $this->user('9811100055', UserRole::Seller);

        $this->send(self::PHONE)->set('phone', '9811100055')->set('otp', $this->lastCode())->call('verify')
            ->assertRedirect(route('seller.dashboard'));
        $this->assertAuthenticatedAs($this->owner);

        $this->expectException(CannotUpdateLockedPropertyException::class);
        $this->send(self::PHONE)->set('sentTo', '9811100055');
    }

    public function test_the_email_side_refuses_customers_admins_and_mobile_numbers(): void
    {
        $this->user('9811100022', UserRole::Customer);
        $this->user('9811100033', UserRole::Admin);

        foreach (['customer-9811100022@zooneone.test', 'admin-9811100033@zooneone.test'] as $email) {
            Livewire::test(Login::class)->set('via', 'email')->set('login', $email)->set('password', 'password')->call('submit')
                ->assertHasErrors('login')->assertSee('Those credentials do not match our records.');
        }
        Livewire::test(Login::class)->set('via', 'email')->set('login', self::PHONE)->set('password', 'password')->call('submit')
            ->assertHasErrors('login')->assertSee('That does not look like a valid email address.');
        $this->assertGuest();
    }
}
