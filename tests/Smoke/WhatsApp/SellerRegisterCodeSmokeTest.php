<?php

declare(strict_types=1);

namespace Tests\Smoke\WhatsApp;

use App\Actions\Auth\RequestPhoneOtpAction;
use App\Actions\Auth\RequestRegisterPhoneOtpAction;
use App\Actions\Auth\VerifyPhoneOtpAction;
use App\Enums\PhoneOtpPurpose;
use App\Enums\UserRole;
use App\Exceptions\OtpRejectedException;
use App\Mail\LoginOtpMail;
use App\Models\PhoneOtp;
use App\Models\SellerAccount;
use App\Models\User;
use App\Support\BusinessName;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use Modules\Customer\Account\Livewire\LoginRegister;
use Tests\Smoke\Concerns\OpensAStore;
use Tests\TestCase;

/**
 * /seller/register sends a real code on WhatsApp (owner, 22/12/2026) instead
 * of comparing against a fixed one. Every refusal asserts no account was made.
 *
 *   php artisan test --testsuite=Smoke --filter=SellerRegisterCodeSmokeTest
 */
final class SellerRegisterCodeSmokeTest extends TestCase
{
    use OpensAStore, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedAVerticalAndAPincode();
        Mail::fake();
        // The email goes after the response; run it inline.
        $this->withoutDefer();
    }

    public function test_the_code_goes_on_whatsapp_and_by_email_and_only_its_hash_is_kept(): void
    {
        $this->fillTheForm(['phone' => '9876501234', 'otpSent' => false])
            ->call('submit')
            ->assertHasNoErrors()
            ->assertSet('otpSent', true)
            ->assertSet('sentTo', '9876501234')
            ->assertSee('Code sent on WhatsApp to')
            ->assertSee('+91 98XXXXXX34')
            ->assertSee('Verify and create account')
            ->assertSee('Resend code in')
            ->assertSee('Back to registration')
            ->assertDontSee('email if WhatsApp');

        $this->assertCount(1, $this->sentToEngine);
        $this->assertSame('919876501234', $this->sentToEngine[0]['phone']);
        $code = $this->lastCodeSent();
        $this->assertSame(
            "{$code} is your ".BusinessName::current().' code to register your store. It expires in 10 minutes.',
            $this->sentToEngine[0]['message'],
        );

        $row = PhoneOtp::query()->sole();
        $this->assertSame(PhoneOtpPurpose::SellerRegister, $row->purpose);
        $this->assertNull($row->user_id);
        $this->assertStringNotContainsString($code, (string) $row->code_hash);
        $this->assertSame(0, User::query()->count());
        Mail::assertSent(LoginOtpMail::class, 1);
        Mail::assertSent(LoginOtpMail::class, fn (LoginOtpMail $mail): bool => $mail->content()->with['text'] === $this->sentToEngine[0]['message']);
    }

    public function test_a_wrong_code_then_the_right_one_creates_the_account(): void
    {
        $form = $this->fillTheForm(['phone' => '9876501234']);
        $right = $this->lastCodeSent();

        $form->set('otp', $this->wrong($right))->call('submit')
            ->assertHasErrors('otp')->assertSee('4 more tries');
        $this->assertSame(0, SellerAccount::query()->count());

        $form->set('otp', $right)->call('submit')
            ->assertHasNoErrors()->assertRedirect(route('seller.status'));

        $owner = SellerAccount::query()->sole()->owner;
        $this->assertSame('9876501234', $owner->phone);
        $this->assertAuthenticatedAs($owner);
        $this->assertNotNull(PhoneOtp::query()->sole()->consumed_at);
    }

    public function test_five_wrong_codes_kill_the_code(): void
    {
        $form = $this->fillTheForm();
        $right = $this->lastCodeSent();

        for ($i = 0; $i < 5; $i++) {
            $form->set('otp', $this->wrong($right))->call('submit')->assertHasErrors('otp');
        }
        $form->assertSee('it has now stopped working');

        $form->set('otp', $right)->call('submit')
            ->assertHasErrors('otp')->assertSee('Too many wrong codes for this one. Ask for a new code.');
        $this->assertSame(0, SellerAccount::query()->count());
    }

    public function test_an_expired_code_is_refused(): void
    {
        $form = $this->fillTheForm();
        $this->travel(11)->minutes();

        $form->call('submit')->assertHasErrors('otp')->assertSee('That code has expired. Ask for a new one.');
        $this->assertSame(0, SellerAccount::query()->count());
    }

    public function test_resend_waits_30_seconds_and_sends_are_capped(): void
    {
        $form = $this->fillTheForm(['phone' => '9876501234', 'otpSent' => false])->call('submit');

        $form->call('resend')->assertHasErrors('otp')->assertSee('before asking for a new code');
        $this->assertCount(1, $this->sentToEngine);

        $this->travel(31)->seconds();
        $form->call('resend')->assertHasNoErrors();
        $this->travel(31)->seconds();
        $form->call('resend')->assertHasNoErrors();
        $this->assertCount(3, $this->sentToEngine);
        $this->assertSame(1, PhoneOtp::query()->whereNull('consumed_at')->count(), 'a new code kills the old');

        // A fourth send in ten minutes: Resend waits out the limit, and so does a fresh submit.
        $this->travel(31)->seconds();
        $form->call('resend')->assertHasErrors('otp')->assertSee('Wait about');
        $form->call('backToDetails')->call('submit')->assertHasErrors('phone')->assertSee('Too many attempts')
            ->assertSet('otpSent', false);
        $this->assertCount(3, $this->sentToEngine);
        $this->assertSame(0, SellerAccount::query()->count());
    }

    public function test_a_number_changed_after_sending_needs_a_new_code(): void
    {
        $form = $this->fillTheForm(['phone' => '9876501111']);
        $old = $this->lastCodeSent();

        $form->set('phone', '9876502222')->call('submit')
            ->assertHasErrors('phone')->assertSee('was changed after the code was sent')
            ->assertSet('otpSent', false)->assertSet('sentTo', '');
        $this->assertSame(0, SellerAccount::query()->count());

        $form->call('submit')->assertSet('sentTo', '9876502222');
        $new = $this->lastCodeSent();

        if ($old !== $new) {
            $form->set('otp', $old)->call('submit')->assertHasErrors('otp');
        }
        $form->set('otp', $new)->call('submit')->assertRedirect(route('seller.status'));
        $this->assertSame('9876502222', SellerAccount::query()->sole()->owner->phone);
    }

    public function test_back_to_details_and_a_new_number_drops_the_old_code(): void
    {
        $form = $this->fillTheForm(['phone' => '9876501111']);
        $old = $this->lastCodeSent();

        $form->call('backToDetails')->assertSet('otpSent', false)
            ->set('phone', '9876502222')->call('submit')->assertSet('sentTo', '9876502222');
        $new = $this->lastCodeSent();

        $form->set('otp', $old === $new ? $this->wrong($new) : $old)->call('submit')->assertHasErrors('otp');
        $this->assertSame(0, SellerAccount::query()->count());
    }

    public function test_a_mobile_or_email_taken_meanwhile_is_refused(): void
    {
        $form = $this->fillTheForm(['phone' => '9876501234', 'email' => 'anil@example.com']);

        User::query()->create([
            'name' => 'Quicker', 'email' => 'quick@zooneone.test', 'phone' => '9876501234',
            'password' => 'password', 'role' => UserRole::Seller, 'is_active' => true,
        ]);
        $form->call('submit')->assertHasErrors(['phone' => 'unique']);

        User::query()->where('email', 'quick@zooneone.test')->update(['phone' => '9876509999', 'email' => 'anil@example.com']);
        $form->call('submit')->assertHasErrors(['email' => 'unique']);

        $this->assertSame(0, SellerAccount::query()->count());
        $this->assertGuest();
    }

    public function test_sign_in_and_registration_codes_do_not_cross(): void
    {
        $customer = User::query()->create([
            'name' => 'Shopper', 'email' => 'shop@zooneone.test', 'phone' => '9876501234',
            'password' => 'password', 'role' => UserRole::Customer, 'is_active' => true,
        ]);
        app(RequestPhoneOtpAction::class)->handle('9876501234', '127.0.0.1');
        $signIn = $this->lastCodeSent();

        $form = $this->fillTheForm(['phone' => '9876501234', 'email' => 'store@zooneone.test']);
        $register = $this->lastCodeSent();

        if ($signIn !== $register) {
            $form->set('otp', $signIn)->call('submit')->assertHasErrors('otp');

            try {
                app(VerifyPhoneOtpAction::class)->handle('9876501234', $register);
                $this->fail('A registration code must not sign anyone in.');
            } catch (OtpRejectedException) {
                // expected
            }
        }

        $this->assertTrue(app(VerifyPhoneOtpAction::class)->handle('9876501234', $signIn)->is($customer));
        $this->assertSame(0, SellerAccount::query()->count());
    }

    public function test_a_customer_sign_up_code_does_not_open_a_seller_account(): void
    {
        $form = $this->fillTheForm(['phone' => '9876501234']);
        $seller = $this->lastCodeSent();

        app(RequestRegisterPhoneOtpAction::class)->handle('9876501234', 'shop@zooneone.test', '127.0.0.1');
        $customer = $this->lastCodeSent();
        $this->assertStringContainsString('code to create your account', $this->sentToEngine[1]['message']);

        if ($customer !== $seller) {
            $form->set('otp', $customer)->call('submit')->assertHasErrors('otp');
        }
        $this->assertSame(0, SellerAccount::query()->count());

        // The customer code did not cancel the seller one.
        $form->set('otp', $seller)->call('submit')->assertRedirect(route('seller.status'));
    }

    public function test_a_seller_code_does_not_create_a_customer_account(): void
    {
        $this->fillTheForm(['phone' => '9876501234']);
        $seller = $this->lastCodeSent();

        $customer = Livewire::test(LoginRegister::class)->call('setMode', 'register')
            ->set('name', 'Fresh Shopper')->set('email', 'fresh@example.com')->set('phone', '9876501234')
            ->set('password', 'secret-password')->set('passwordConfirmation', 'secret-password')
            ->call('sendRegisterCode')->assertSet('registerStep', 'code');

        $customer->set('code', $seller === $this->lastCodeSent() ? $this->wrong($seller) : $seller)
            ->call('register')->assertHasErrors('code')->assertNoRedirect();

        $this->assertFalse(User::query()->where('email', 'fresh@example.com')->exists());
        $this->assertGuest();
    }

    public function test_when_whatsapp_is_down_the_code_still_goes_to_the_form_email_unsaid(): void
    {
        $this->engineMode = 'qr';

        $this->fillTheForm(['email' => 'owner@zooneone.test', 'otpSent' => false])
            ->call('submit')->assertHasNoErrors()->assertSet('otpSent', true)
            ->assertSee('Code sent on WhatsApp to')->assertDontSee('email if WhatsApp');

        $this->assertSame([], $this->sentToEngine);
        Mail::assertSent(LoginOtpMail::class, fn (LoginOtpMail $mail): bool => $mail->hasTo('owner@zooneone.test'));
    }

    public function test_the_browser_cannot_open_the_code_step_itself(): void
    {
        $this->expectException(CannotUpdateLockedPropertyException::class);
        $this->fillTheForm(['otpSent' => false])->set('otpSent', true);
    }

    public function test_the_browser_cannot_move_the_code_to_another_number(): void
    {
        $this->expectException(CannotUpdateLockedPropertyException::class);
        $this->fillTheForm()->set('sentTo', '9876509999');
    }

    private function wrong(string $right): string
    {
        return $right === '000000' ? '111111' : '000000';
    }
}
