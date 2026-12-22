<?php

declare(strict_types=1);

namespace Modules\Customer\Account\Livewire;

use App\Actions\Auth\RequestPhoneOtpAction;
use App\Actions\Auth\VerifyPhoneOtpAction;
use App\Enums\PhoneCodeOutcome;
use App\Exceptions\OtpRejectedException;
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
 * An unregistered number is told so, with a button to Create account (owner's
 * decision 22/12/2026); a seller's or admin's number reads the same, and every
 * lookup counts against the rate limits, so numbers cannot be checked in bulk.
 * It signs in only; creating an account stays with LoginRegister.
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

    /** The number the code went to. Verify reads this, never the editable field. */
    #[Locked]
    public string $sentTo = '';

    /** The last number tried has no customer account: offer Create account. */
    #[Locked]
    public bool $notRegistered = false;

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
        $this->notRegistered = false;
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

        $outcome = $request->handle($this->phone, request()->ip());

        if ($outcome !== PhoneCodeOutcome::Sent) {
            $this->refuse($outcome);

            return;
        }

        $this->sentTo = (string) WhatsAppNumber::tenDigits($this->phone);
        $this->step = 'code';
        $this->sentAt = now()->getTimestamp();
        $this->reset('code');
        $this->resetValidation();
        // The view says "Sign-in code sent on WhatsApp to +91 98XXXXXX44" for as long as the
        // code step shows. The email-fallback sentence that went with it is hidden on the
        // owner's request 22/12/2026 (the fallback itself still works):
        // 'If WhatsApp is not working, it goes to the email address on the account.'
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

    /** "Create account" under a number that has none: the parent opens that tab with it filled in. */
    public function createAccount(): void
    {
        $this->dispatch('start-register', phone: (string) WhatsAppNumber::tenDigits($this->phone))
            ->to(LoginRegister::class);
    }

    public function changePhone(): void
    {
        $this->step = 'phone';
        $this->sentTo = '';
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

        // A crafted request may edit $phone; the code belongs to the number it went to.
        $this->phone = $this->sentTo;
        $this->ensureCanEnterPhoneCode();
        $this->countPhoneCodeEntry();

        try {
            $user = $verify->handle($this->sentTo, $this->code);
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
        return WhatsAppNumber::masked($this->sentTo !== '' ? $this->sentTo : $this->phone);
    }

    private function refuse(PhoneCodeOutcome $outcome): void
    {
        $this->notRegistered = $outcome === PhoneCodeOutcome::NotRegistered;

        $this->addError('phone', match ($outcome) {
            PhoneCodeOutcome::SwitchedOff => 'This account is switched off. Please contact support.',
            PhoneCodeOutcome::SharedNumber => 'This number is on more than one account. Please sign in with your email.',
            default => 'This number is not registered. Please create an account first.',
        });
        $this->dispatch('crud-focus-invalid', field: 'phone');
    }
}
