<?php

declare(strict_types=1);

namespace Tests\Smoke\WhatsApp;

use App\Actions\Auth\VerifyPhoneOtpAction;
use App\Enums\PhoneOtpPurpose;
use App\Enums\UserRole;
use App\Exceptions\OtpRejectedException;
use App\Models\PhoneOtp;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use Modules\Customer\Account\Livewire\LoginRegister;
use Tests\Smoke\WhatsApp\Concerns\FakesWhatsAppEngine;
use Tests\Smoke\WhatsApp\Concerns\FillsCreateAccount;
use Tests\TestCase;

/**
 * What the Create account code refuses: another number, a sign-in code, too
 * many sends, details taken while the code was on its way, and a resend that
 * comes too soon. Happy path: RegisterWhatsAppCodeSmokeTest.
 *
 *   php artisan test --filter=RegisterCodeGuardsSmokeTest
 */
final class RegisterCodeGuardsSmokeTest extends TestCase
{
    use FakesWhatsAppEngine;
    use FillsCreateAccount;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->fakeEngine();
        Mail::fake();
    }

    public function test_the_account_gets_the_number_the_code_went_to_whatever_the_form_says(): void
    {
        $screen = $this->sendFor();
        $screen->set('phone', '9811100099')->set('code', $this->lastCode())->call('register')->assertRedirect();

        $this->assertSame('9811100088', User::query()->where('email', 'fresh@example.com')->value('phone'));
        $this->assertFalse(User::query()->where('phone', '9811100099')->exists());

        $this->expectException(CannotUpdateLockedPropertyException::class);
        $this->sendFor(['email' => 'second@example.com', 'phone' => '9811100077'])->set('codeSentTo', '9811100099');
    }

    public function test_change_details_needs_a_new_code(): void
    {
        $screen = $this->sendFor();
        $code = $this->lastCode();

        $screen->call('changeDetails')->assertSet('registerStep', 'details')->assertSet('codeSentTo', '')
            ->assertSee('Send code on WhatsApp')->assertSet('phone', '9811100088');

        // A crafted call straight to register, with the old code, makes nothing.
        $screen->set('phone', '9811100099')->set('code', $code)->call('register')
            ->assertHasErrors('phone')->assertSee('to get your code first');
        $this->assertSame(0, User::query()->count());

        $screen->call('sendRegisterCode')->assertSet('codeSentTo', '9811100099');
        $this->assertSame('919811100099', end($this->sentToEngine)['phone']);
    }

    public function test_a_sign_in_code_cannot_make_an_account_and_a_sign_up_code_cannot_sign_in(): void
    {
        $screen = $this->sendFor();
        $signUpCode = $this->lastCode();

        $owner = User::query()->create([
            'name' => 'Other', 'email' => 'other@example.com', 'phone' => '9811100055',
            'password' => 'password', 'role' => UserRole::Customer, 'is_active' => true,
        ]);
        PhoneOtp::query()->create([
            'phone' => '9811100088', 'purpose' => PhoneOtpPurpose::SignIn, 'user_id' => $owner->id,
            'code_hash' => Hash::make('424242'), 'expires_at' => now()->addMinutes(10),
        ]);

        $screen->set('code', $signUpCode === '424242' ? '434343' : '424242')->call('register')->assertHasErrors('code');
        $this->assertFalse(User::query()->where('email', 'fresh@example.com')->exists());

        $this->expectException(OtpRejectedException::class);
        app(VerifyPhoneOtpAction::class)->handle('9811100055', $signUpCode);
    }

    public function test_resend_waits_30_seconds_then_the_old_code_stops_working(): void
    {
        $screen = $this->sendFor();
        $first = $this->lastCode();

        $screen->call('resendRegisterCode')->assertHasErrors('phone')->assertSee('before asking for a new code');
        $this->assertCount(1, $this->sentToEngine);

        $this->travel(31)->seconds();
        $screen->call('resendRegisterCode')->assertHasNoErrors()->assertSet('registerStep', 'code');
        $this->assertCount(2, $this->sentToEngine);
        $this->assertSame('919811100088', $this->sentToEngine[1]['phone']);

        if ($first !== $this->lastCode()) {
            $screen->set('code', $first)->call('register')->assertHasErrors('code');
        }
        $screen->set('code', $this->lastCode())->call('register')->assertRedirect();
    }

    public function test_too_many_sends_are_refused(): void
    {
        $screen = $this->sendFor();

        foreach (range(1, 2) as $n) {
            $this->travel(31)->seconds();
            $screen->call('resendRegisterCode')->assertHasNoErrors();
        }

        // Three codes for one number from one connection in ten minutes: the fourth waits.
        $this->travel(31)->seconds();
        $screen->call('resendRegisterCode')->assertHasErrors('phone')->assertSee('Wait about');
        $screen->call('changeDetails')->call('sendRegisterCode')
            ->assertHasErrors('phone')->assertSee('Too many attempts')->assertSet('registerStep', 'details');

        $this->assertCount(3, $this->sentToEngine);
        $this->assertSame(0, User::query()->count());
    }

    public function test_a_mobile_or_email_taken_while_the_code_was_out_makes_nothing(): void
    {
        $screen = $this->sendFor();
        $code = $this->lastCode();
        $taker = User::query()->create([
            'name' => 'Quick', 'email' => 'quick@example.com', 'phone' => '9811100088',
            'password' => 'password', 'role' => UserRole::Customer, 'is_active' => true,
        ]);

        $screen->set('code', $code)->call('register')->assertHasErrors(['phone' => 'unique'])
            ->assertSet('registerStep', 'details')->assertSee('An account already uses that mobile number.');
        $this->assertSame(1, User::query()->count());

        $taker->forceFill(['phone' => '9811100011', 'email' => 'fresh2@example.com'])->save();
        $screen = $this->sendFor(['email' => 'fresh2x@example.com']);
        $taker->forceFill(['email' => 'fresh2x@example.com'])->save();

        $screen->set('code', $this->lastCode())->call('register')->assertHasErrors(['email' => 'unique']);
        $this->assertSame(1, User::query()->count());
        $this->assertGuest();
    }

    public function test_switching_tabs_drops_the_code_step(): void
    {
        $this->sendFor()->call('setMode', 'login')->call('setMode', 'register')
            ->assertSet('registerStep', 'details')->assertSet('codeSentTo', '');

        Livewire::test(LoginRegister::class)->dispatch('start-register', phone: '9811100088')
            ->assertSet('registerStep', 'details')->assertSet('phone', '9811100088');
    }
}
