<?php

declare(strict_types=1);

namespace Tests\Smoke\Concerns;

use App\Actions\Auth\ResetSellerPasswordAction;
use App\Enums\UserRole;
use App\Exceptions\OtpRejectedException;
use App\Mail\SellerPasswordResetMail;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Modules\Seller\Auth\Livewire\ForgotPassword;

/** One active seller, a faked mailer, and the steps of a password reset. */
trait ResetsASellerPassword
{
    private const EMAIL = 'seller@zooneone.test';

    private User $seller;

    protected function setUp(): void
    {
        parent::setUp();

        // The app mails after the response; run it inline except where a test
        // drives the real HTTP stack.
        $this->withoutDefer();
        Mail::fake();

        $this->seller = $this->account(self::EMAIL, UserRole::Seller);
    }

    private function account(string $email, UserRole $role, bool $active = true): User
    {
        return User::query()->create([
            'name' => 'Smoke Person',
            'email' => $email,
            'password' => 'old-password',
            'role' => $role,
            'is_active' => $active,
        ]);
    }

    private function requestCode(string $email = self::EMAIL): Testable
    {
        return Livewire::test(ForgotPassword::class)->set('email', $email)->call('sendCode');
    }

    private function fill(Testable $screen, string $code): Testable
    {
        return $screen->set('code', $code)
            ->set('password', 'new-password')
            ->set('passwordConfirmation', 'new-password')
            ->call('resetPassword');
    }

    private function reset(string $code): void
    {
        app(ResetSellerPasswordAction::class)->handle(self::EMAIL, $code, 'new-password', 'this-session');
    }

    private function mailedCode(): string
    {
        return Mail::sent(SellerPasswordResetMail::class)->last()->content()->with['code'];
    }

    private function wrongCode(): string
    {
        return $this->mailedCode() === '000000' ? '111111' : '000000';
    }

    private function assertRefused(string $code): void
    {
        try {
            $this->reset($code);
        } catch (OtpRejectedException) {
            $this->addToAssertionCount(1);

            return;
        }

        $this->fail('The code was accepted.');
    }

    private function assertPasswordUnchanged(): void
    {
        $this->assertTrue(Hash::check('old-password', $this->seller->refresh()->password));
    }
}
