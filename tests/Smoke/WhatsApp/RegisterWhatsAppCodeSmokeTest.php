<?php

declare(strict_types=1);

namespace Tests\Smoke\WhatsApp;

use App\Enums\PhoneOtpPurpose;
use App\Enums\UserRole;
use App\Mail\LoginOtpMail;
use App\Models\PhoneOtp;
use App\Models\User;
use App\Support\BusinessName;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\Smoke\WhatsApp\Concerns\FakesWhatsAppEngine;
use Tests\Smoke\WhatsApp\Concerns\FillsCreateAccount;
use Tests\TestCase;

/**
 * Create account sends a code on WhatsApp to the mobile typed, and makes the
 * account only with the right code (owner, 22/12/2026). This file: the send,
 * the happy path and the code refusals. Guards: RegisterCodeGuardsSmokeTest.
 *
 *   php artisan test --filter=RegisterWhatsAppCodeSmokeTest
 */
final class RegisterWhatsAppCodeSmokeTest extends TestCase
{
    use FakesWhatsAppEngine;
    use FillsCreateAccount;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->fakeEngine();
        Mail::fake();
        // The email goes after the response; run it inline.
        $this->withoutDefer();
        User::query()->create([
            'name' => 'Old Shopper', 'email' => 'old@example.com', 'phone' => '9811100044',
            'password' => 'password', 'role' => UserRole::Customer, 'is_active' => true,
        ]);
    }

    public function test_every_field_is_checked_before_any_code_is_sent(): void
    {
        $this->sendFor(['phone' => '', 'name' => '', 'email' => 'bad'])
            ->assertHasErrors(['phone' => 'required', 'name' => 'required', 'email' => 'email'])
            ->assertDispatched('crud-focus-invalid', field: 'phone')
            ->assertSet('registerStep', 'details');

        $this->sendFor(['name' => ''])->assertDispatched('crud-focus-invalid', field: 'name');
        $this->sendFor(['phone' => '9811100044'])->assertHasErrors(['phone' => 'unique'])
            ->assertSee('An account already uses that mobile number. Sign in instead.');
        $this->sendFor(['email' => 'old@example.com'])->assertHasErrors(['email' => 'unique'])
            ->assertSee('An account already uses that email address. Sign in instead.');

        $this->assertSame([], $this->sentToEngine);
        $this->assertSame(0, PhoneOtp::query()->count());
    }

    public function test_the_code_goes_on_whatsapp_and_by_email_with_the_sign_up_text_and_no_account_yet(): void
    {
        $this->sendFor()->assertHasNoErrors()->assertSet('registerStep', 'code')->assertSet('codeSentTo', '9811100088')
            ->assertSee('Code sent on WhatsApp to')->assertSee('+91 98XXXXXX88')
            ->assertSee('Verify and create account')->assertSee('Resend code in')->assertSee('Change details')
            ->assertDontSee('by email');

        $this->assertCount(1, $this->sentToEngine);
        $this->assertSame('919811100088', $this->sentToEngine[0]['phone']);
        $code = $this->lastCode();
        $this->assertSame(
            "{$code} is your ".BusinessName::current().' code to create your account. It expires in 10 minutes.',
            $this->sentToEngine[0]['message'],
        );

        $row = PhoneOtp::query()->sole();
        $this->assertSame(PhoneOtpPurpose::Register, $row->purpose);
        $this->assertNull($row->user_id);
        $this->assertStringNotContainsString($code, (string) $row->code_hash);
        $this->assertFalse(User::query()->where('email', 'fresh@example.com')->exists());
        Mail::assertSent(LoginOtpMail::class, 1);
        Mail::assertSent(LoginOtpMail::class, fn (LoginOtpMail $mail): bool => $mail->hasTo('fresh@example.com')
            && $mail->content()->with['text'] === $this->sentToEngine[0]['message']);
    }

    public function test_the_right_code_makes_the_account_and_signs_in(): void
    {
        $screen = $this->sendFor();
        $screen->set('code', $this->lastCode())->call('register')->assertHasNoErrors()->assertRedirect(route('customer.home'));

        $created = User::query()->where('email', 'fresh@example.com')->sole();
        $this->assertSame('9811100088', $created->phone);
        $this->assertSame(UserRole::Customer, $created->role);
        $this->assertTrue($created->is_active);
        $this->assertAuthenticatedAs($created);
        $this->assertNotNull(PhoneOtp::query()->sole()->consumed_at);
    }

    public function test_a_wrong_code_makes_nothing_and_says_how_many_tries_are_left(): void
    {
        $screen = $this->sendFor();
        $screen->set('code', $this->wrong($this->lastCode()))->call('register')
            ->assertHasErrors('code')->assertSee('That code is not right. 4 more tries before it stops working.')
            ->assertDispatched('crud-focus-invalid', field: 'code')->assertNoRedirect();

        $screen->set('code', '12')->call('register')->assertHasErrors(['code' => 'digits']);

        $this->assertGuest();
        $this->assertFalse(User::query()->where('email', 'fresh@example.com')->exists());
    }

    public function test_an_expired_code_makes_nothing(): void
    {
        $screen = $this->sendFor();
        $code = $this->lastCode();
        $this->travel(11)->minutes();

        $screen->set('code', $code)->call('register')->assertSee('That code has expired. Ask for a new one.');
        $this->assertGuest();
        $this->assertSame(1, User::query()->count());
    }

    public function test_five_wrong_codes_kill_it_even_for_the_right_one(): void
    {
        $screen = $this->sendFor();
        $code = $this->lastCode();

        foreach (range(1, 5) as $try) {
            $screen->set('code', $this->wrong($code))->call('register');
        }
        $screen->assertSee('That code is not right, and it has now stopped working. Ask for a new one.');

        $screen->set('code', $code)->call('register')->assertSee('Too many wrong codes for this one. Ask for a new code.');
        $this->assertGuest();
        $this->assertSame(1, User::query()->count());
    }

    public function test_when_whatsapp_is_down_the_code_still_goes_to_the_email_typed(): void
    {
        $this->engineMode = 'qr';

        $this->sendFor()->assertSet('registerStep', 'code')->assertDontSee('by email');

        $this->assertSame([], $this->sentToEngine);
        Mail::assertSent(LoginOtpMail::class, fn (LoginOtpMail $mail): bool => $mail->hasTo('fresh@example.com'));
    }
}
