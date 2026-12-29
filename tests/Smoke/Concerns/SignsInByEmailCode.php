<?php

declare(strict_types=1);

namespace Tests\Smoke\Concerns;

use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Modules\Customer\Account\Livewire\LoginRegister;
use Modules\Customer\Account\Livewire\OtpLogin;

/**
 * A customer signs in on the "Email" side of the Sign in tab: address, then the
 * code. The address gets the standing test code, so no mail is read or sent.
 */
trait SignsInByEmailCode
{
    /** Opens the sign-in page (from $referer, when given), then signs in on it. */
    private function signInByEmailCode(string $email, ?string $referer = null): Testable
    {
        ($referer === null ? Livewire::getFacadeRoot() : Livewire::withHeaders(['Referer' => $referer]))
            ->test(LoginRegister::class);

        return $this->enterEmailCode($email);
    }

    /** The form alone, for a sign-in page that is already open. */
    private function enterEmailCode(string $email, string $code = '123456'): Testable
    {
        config(['login_otp.test_emails' => [$email], 'login_otp.test_code' => '123456']);

        return Livewire::test(OtpLogin::class)
            ->set('email', $email)->call('sendCode')
            ->set('code', $code)->call('verify');
    }
}
