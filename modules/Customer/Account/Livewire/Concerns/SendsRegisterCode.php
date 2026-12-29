<?php

declare(strict_types=1);

namespace Modules\Customer\Account\Livewire\Concerns;

use App\Actions\Auth\RequestRegisterPhoneOtpAction;
use App\WhatsApp\WhatsAppNumber;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Modules\Customer\Account\Livewire\MobileCodeSignIn;

/**
 * Create account, step one (owner, 22/12/2026): check every field, then send
 * a code on WhatsApp to the mobile typed, and the same code to the email typed.
 * The number it went to is kept in a locked property; the account is made only
 * with that number.
 *
 * Needs ValidatesCustomerRegistration, ThrottlesCustomerSignup and
 * ThrottlesPhoneOtpLogin on the component: the WhatsApp limits are the same
 * ones sign-in uses, since every code costs the same message.
 */
trait SendsRegisterCode
{
    /** 'details' while filling in the form, 'code' once a code has been sent. */
    #[Locked]
    public string $registerStep = 'details';

    public string $code = '';

    /** The number the code went to. The account gets this, never the editable field. */
    #[Locked]
    public string $codeSentTo = '';

    /** When the last code was sent (Unix time), for the resend countdown. */
    #[Locked]
    public int $codeSentAt = 0;

    public function sendRegisterCode(RequestRegisterPhoneOtpAction $request): void
    {
        $this->validateRegistration();
        $this->ensureSignupNotThrottled();
        $this->ensureCanRequestPhoneCode();
        $this->countPhoneCodeRequest();

        $request->handle($this->phone, mb_strtolower(trim($this->email)), request()->ip());

        $this->codeSentTo = (string) WhatsAppNumber::tenDigits($this->phone);
        $this->codeSentAt = now()->getTimestamp();
        $this->registerStep = 'code';
        $this->reset('code');
        $this->resetValidation();
    }

    /** "Resend code": a new code to the same number, once the countdown has run out. */
    public function resendRegisterCode(RequestRegisterPhoneOtpAction $request): void
    {
        $wait = $this->registerResendIn();

        if ($wait > 0) {
            $minutes = (int) ceil($wait / 60);

            throw ValidationException::withMessages([
                'phone' => $wait > 60
                    ? "Wait about {$minutes} minutes before asking for a new code."
                    : "Wait {$wait} seconds before asking for a new code.",
            ]);
        }

        $this->phone = $this->codeSentTo;
        $this->sendRegisterCode($request);
    }

    /** Back to the form. Any change to the number needs a new code. */
    public function changeDetails(): void
    {
        $this->registerStep = 'details';
        $this->codeSentTo = '';
        $this->codeSentAt = 0;
        $this->reset('code');
        $this->resetValidation();
    }

    /** Seconds until "Resend code" works: the short pause, or the rate limit's own wait. */
    public function registerResendIn(): int
    {
        $pause = $this->codeSentAt + MobileCodeSignIn::RESEND_AFTER - now()->getTimestamp();

        return max(0, $pause, $this->phoneCodeWaitSeconds());
    }

    public function registerMaskedPhone(): string
    {
        return WhatsAppNumber::masked($this->codeSentTo);
    }
}
