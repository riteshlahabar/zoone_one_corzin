<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Actions\Auth\RequestEmailOtpAction;
use App\Actions\Auth\RequestSellerPasswordResetAction;
use App\Actions\Auth\VerifyEmailOtpAction;
use App\Enums\UserRole;
use App\Exceptions\OtpRejectedException;
use App\Mail\LoginOtpMail;
use App\Mail\SellerPasswordResetMail;
use App\Models\EmailOtp;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Modules\Seller\Auth\Livewire\ForgotPassword;
use RuntimeException;
use Tests\Smoke\Concerns\ResetsASellerPassword;
use Tests\TestCase;

/**
 * What a seller password reset refuses: floods, address probing, other roles,
 * blocked accounts, sign-in codes and tampering.
 */
final class SellerForgotPasswordSecuritySmokeTest extends TestCase
{
    use RefreshDatabase, ResetsASellerPassword;

    public function test_requests_are_throttled_per_email(): void
    {
        for ($i = 1; $i <= 5; $i++) {
            $this->requestCode()->assertHasNoErrors();
        }

        $this->requestCode()->assertHasErrors('email')->assertSee('Too many attempts');
        Mail::assertSent(SellerPasswordResetMail::class, 5);
    }

    public function test_requests_are_throttled_per_connection(): void
    {
        for ($i = 1; $i <= 20; $i++) {
            $this->requestCode("nobody{$i}@zooneone.test")->assertHasNoErrors();
        }
        $this->requestCode('nobody21@zooneone.test')->assertHasErrors('email');
    }

    public function test_code_entry_is_throttled(): void
    {
        $screen = $this->requestCode();
        $code = $this->mailedCode();

        for ($i = 1; $i <= 10; $i++) {
            $this->fill($screen, $this->wrongCode())->assertSee('That code is wrong or no longer valid');
        }

        $this->fill($screen, $code)->assertHasErrors('code')->assertSee('Too many attempts');
        $this->assertPasswordUnchanged();
    }

    public function test_only_an_active_sellers_address_is_mailed_and_the_screen_never_says_so(): void
    {
        $this->account('shopper@zooneone.test', UserRole::Customer);
        $this->account('boss@zooneone.test', UserRole::Admin);
        $this->account('blocked@zooneone.test', UserRole::Seller, active: false);

        $real = $this->requestCode();
        $realPage = $this->pageOf($real, self::EMAIL);
        $realRefusal = $this->fill($real, $this->wrongCode())->errors()->first('code');
        Mail::assertSentCount(1);

        foreach (['nobody@zooneone.test', 'shopper@zooneone.test', 'boss@zooneone.test', 'blocked@zooneone.test'] as $email) {
            $screen = $this->requestCode($email)->assertHasNoErrors();

            $this->assertSame($realPage, $this->pageOf($screen, $email));
            $this->assertSame($realRefusal, $this->fill($screen, '123456')->errors()->first('code'));
        }

        Mail::assertSentCount(1);
        $this->assertFalse(User::query()->where('email', 'blocked@zooneone.test')->sole()->is_active);
    }

    public function test_a_seller_deactivated_after_asking_cannot_reset(): void
    {
        app(RequestSellerPasswordResetAction::class)->handle(self::EMAIL);
        $this->seller->forceFill(['is_active' => false])->save();

        $this->assertRefused($this->mailedCode());
        $this->assertFalse($this->seller->refresh()->is_active);
        $this->assertPasswordUnchanged();
    }

    public function test_login_codes_and_reset_codes_are_not_interchangeable(): void
    {
        // A reset code is no sign-in code, even if the account became a customer's.
        app(RequestSellerPasswordResetAction::class)->handle(self::EMAIL);
        $resetCode = $this->mailedCode();
        $this->assertSame(0, EmailOtp::query()->count());

        $this->seller->forceFill(['role' => UserRole::Customer])->save();
        try {
            app(VerifyEmailOtpAction::class)->handle(self::EMAIL, $resetCode);
            $this->fail('A reset code signed somebody in.');
        } catch (OtpRejectedException) {
        }

        // And a live sign-in code resets nothing once the account is a seller's.
        Cache::flush();
        app(RequestEmailOtpAction::class)->handle(self::EMAIL);
        $loginCode = substr(Mail::sent(LoginOtpMail::class)->last()->content()->with['text'], 0, 6);
        $this->seller->forceFill(['role' => UserRole::Seller])->save();

        $this->assertRefused($loginCode);
        $this->assertPasswordUnchanged();
    }

    public function test_the_standing_test_code_does_not_apply_to_resets(): void
    {
        // Not six digits, so no random code can equal it.
        config(['login_otp.test_emails' => [self::EMAIL], 'login_otp.test_code' => 'standing']);

        app(RequestSellerPasswordResetAction::class)->handle(self::EMAIL);

        $this->assertMatchesRegularExpression('/^\d{6}$/', $this->mailedCode());
        $this->assertRefused('standing');
    }

    public function test_the_requested_address_cannot_be_set_from_the_browser(): void
    {
        $this->expectException(CannotUpdateLockedPropertyException::class);

        Livewire::test(ForgotPassword::class)->set('requestedEmail', self::EMAIL);
    }

    public function test_a_failed_send_looks_the_same_and_logs_no_code(): void
    {
        $log = Log::spy();
        Mail::shouldReceive('to')->andThrow(new RuntimeException('smtp down'));

        $this->requestCode()->assertHasNoErrors()->assertSee('If nothing arrives');

        $log->shouldHaveReceived('warning')->once()->withArgs(
            fn (string $message, array $context): bool => $context === ['user_id' => $this->seller->id, 'error' => 'smtp down'],
        );
    }

    /** What the visitor sees, with the typed address and Livewire's own ids taken out. */
    private function pageOf(Testable $screen, string $email): string
    {
        return str_replace($email, '', strip_tags($screen->html()));
    }
}
