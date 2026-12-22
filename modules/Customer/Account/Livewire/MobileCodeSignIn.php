<?php

declare(strict_types=1);

namespace Modules\Customer\Account\Livewire;

use App\Actions\Auth\RequestPhoneOtpAction;
use App\Actions\Auth\VerifyPhoneOtpAction;
use App\Exceptions\OtpRejectedException;
use App\Support\BusinessName;
use App\WhatsApp\WhatsAppNumber;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Modules\Customer\Account\Livewire\Concerns\FocusesFirstInvalidField;
use Modules\Customer\Account\Livewire\Concerns\ThrottlesPhoneOtpLogin;
use Modules\Customer\Shell\SignIn\ContinueAfterSignIn;

/**
 * The "Mobile number" side of the Sign in tab: a code sent on WhatsApp to the
 * number on the account, or to the account's email when WhatsApp is down.
 * Lives inside LoginRegister, which has already called arrive() for the page.
 *
 * It never says whether an account exists: step one always advances with the
 * same sentence, which names both places the code may go. It signs in only;
 * creating an account stays with LoginRegister.
 */
final class MobileCodeSignIn extends Component
{
    use FocusesFirstInvalidField;
    use ThrottlesPhoneOtpLogin;

    /** Seconds before "Resend code" works, so one tap cannot send a burst. */
    public const RESEND_AFTER = 30;

    /** 'phone' while asking for the number, 'code' once one has been sent. */
    #[Locked]
    public string $step = 'phone';

    public string $phone = '';

    public string $code = '';

    /** When the last code was asked for (Unix time), for the resend countdown. */
    #[Locked]
    public int $sentAt = 0;

    public function render(): View
    {
        return view('customer::account.mobile-code-sign-in', [
            'validMinutes' => RequestPhoneOtpAction::VALID_MINUTES,
        ]);
    }

    public function sendCode(RequestPhoneOtpAction $request): void
    {
        $this->phone = trim($this->phone);
        $this->validateAndFocus(
            ['phone' => ['required', 'string', 'max:16', function (string $attribute, mixed $value, \Closure $fail): void {
                if (WhatsAppNumber::tenDigits((string) $value) === null) {
                    $fail('Enter a 10-digit mobile number starting with 6, 7, 8 or 9.');
                }
            }]],
            [
                'phone.required' => 'Enter the mobile number on your account.',
                'phone.max' => 'Enter a 10-digit mobile number starting with 6, 7, 8 or 9.',
            ],
            ['phone'],
        );

        $this->ensureCanRequestPhoneCode();
        $this->countPhoneCodeRequest();

        $request->handle($this->phone, request()->ip());

        $this->step = 'code';
        $this->sentAt = now()->getTimestamp();
        $this->reset('code');
        $this->resetValidation();

        session()->now(
            'success',
            'If that number has a '.BusinessName::current().' account, a sign-in code is on its way on WhatsApp.',
            // Email-fallback sentence hidden on the owner's request 22/12/2026 (the fallback itself still works):
            // .' If WhatsApp is not working, it goes to the email address on the account.'
        );
    }

    /** "Resend code": the same request, once the countdown has run out. */
    public function resend(RequestPhoneOtpAction $request): void
    {
        $wait = $this->resendIn();

        if ($wait > 0) {
            $minutes = (int) ceil($wait / 60);

            throw ValidationException::withMessages([
                'phone' => $wait > 60
                    ? "Wait about {$minutes} minutes before asking for a new code."
                    : "Wait {$wait} seconds before asking for a new code.",
            ]);
        }

        $this->sendCode($request);
    }

    public function changePhone(): void
    {
        $this->step = 'phone';
        $this->reset('code');
        $this->resetValidation();
    }

    public function verify(VerifyPhoneOtpAction $verify): mixed
    {
        $this->validateAndFocus(
            ['code' => ['required', 'digits:6']],
            [
                'code.required' => 'Enter the six-digit code we sent you.',
                'code.digits' => 'The code is six digits.',
            ],
            ['code'],
        );

        $this->ensureCanEnterPhoneCode();
        $this->countPhoneCodeEntry();

        try {
            $user = $verify->handle($this->phone, $this->code);
        } catch (OtpRejectedException $e) {
            $this->addError($e->field, $e->getMessage());
            $this->dispatch('crud-focus-invalid', field: $e->field);

            return null;
        }

        $this->clearPhoneOtpThrottles();

        // No "remember me": a one-off code must not become a long session.
        Auth::login($user);
        session()->regenerate();

        return $this->redirect(app(ContinueAfterSignIn::class)->url($user));
    }

    /** Seconds until "Resend code" works: the short pause, or the rate limit's own wait. */
    public function resendIn(): int
    {
        $pause = $this->sentAt + self::RESEND_AFTER - now()->getTimestamp();

        return max(0, $pause, $this->phoneCodeWaitSeconds());
    }

    public function maskedPhone(): string
    {
        return WhatsAppNumber::masked($this->phone);
    }
}
