<?php

declare(strict_types=1);

namespace Tests\Smoke\Concerns;

use App\Mail\LoginOtpMail;
use Illuminate\Support\Facades\Mail;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Modules\Seller\Auth\Livewire\EmailCodeSignIn;

/** The steps of the seller login's Email side. The test calls Mail::fake() and withoutDefer() first. */
trait DrivesSellerEmailSignIn
{
    private function askByEmail(string $email): Testable
    {
        return Livewire::test(EmailCodeSignIn::class)->set('email', $email)->call('sendCode');
    }

    private function signInByEmail(string $email): Testable
    {
        $screen = $this->askByEmail($email)->assertHasNoErrors()->assertSet('step', 'code');

        return $screen->set('otp', $this->mailedLoginCode())->call('verify');
    }

    private function mailedLoginCode(): string
    {
        return substr(Mail::sent(LoginOtpMail::class)->last()->content()->with['text'], 0, 6);
    }

    private function wrongLoginCode(): string
    {
        return $this->mailedLoginCode() === '000000' ? '111111' : '000000';
    }
}
