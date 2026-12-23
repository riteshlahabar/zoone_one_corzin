<?php

declare(strict_types=1);

namespace Modules\Seller\Auth\Livewire;

use App\Actions\Auth\RequestPhoneOtpAction;
use App\Actions\Auth\VerifyPhoneOtpAction;
use App\Enums\PhoneCodeOutcome;
use App\Enums\PhoneOtpPurpose;
use App\Exceptions\OtpRejectedException;
use App\WhatsApp\WhatsAppNumber;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Modules\Seller\Auth\Livewire\Concerns\FocusesFirstInvalidField;
use Modules\Seller\Auth\Livewire\Concerns\ThrottlesRegistrationCode;

/**
 * The "Mobile number" side of the seller login (owner, 22/12/2026), the same
 * as the customer sign-in: a code sent on WhatsApp to the number on the
 * account, or to the account's email when WhatsApp is down. Lives in Login.
 *
 * The code is a SellerSignIn one, so a customer code opens nothing here. A
 * number with no seller or staff login reads as not registered, customers'
 * and admins' too, and every lookup counts against the rate limits, so numbers
 * cannot be checked in bulk. What the account may then open is, as after a
 * password, for EnsureSellerRole and EnsureSellerApproved to say.
 */
final class MobileCodeSignIn extends Component
{
    use FocusesFirstInvalidField;
    use ThrottlesRegistrationCode;

    /** Seconds before "Resend code" works, so one tap cannot send a burst. */
    public const RESEND_AFTER = 30;

    /** On-screen order, for the scroll-to-first-invalid rule. */
    private const FIELD_ORDER = ['phone', 'otp'];

    private const BAD_NUMBER = 'Enter a 10-digit mobile number starting with 6, 7, 8 or 9.';

    /** 'phone' while asking for the number, 'code' once one has been sent. */
    #[Locked]
    public string $step = 'phone';

    public string $phone = '';

    public string $otp = '';

    /** The number the code went to. Verify reads this, never the editable field. */
    #[Locked]
    public string $sentTo = '';

    /** The last number tried has no seller login: offer Create account. */
    #[Locked]
    public bool $notRegistered = false;

    /** When the last code was sent (Unix time), for the resend countdown. */
    #[Locked]
    public int $sentAt = 0;

    public function render(): View
    {
        return view('seller-auth::mobile-code-sign-in', [
            'maskedPhone' => WhatsAppNumber::masked($this->sentTo),
            'resendWait' => $this->step === 'code' ? $this->resendIn() : 0,
        ]);
    }

    public function sendCode(RequestPhoneOtpAction $request): void
    {
        $this->phone = trim($this->phone);
        $this->notRegistered = false;
        $this->validateAndFocus(['phone' => ['required', 'string', 'max:16', function (string $attribute, mixed $value, \Closure $fail): void {
            if (WhatsAppNumber::tenDigits((string) $value) === null) {
                $fail(self::BAD_NUMBER);
            }
        }]]);

        $this->ensureCanSendCode();
        $this->countCodeSend();

        $outcome = $request->handle($this->phone, request()->ip(), PhoneOtpPurpose::SellerSignIn);

        if ($outcome !== PhoneCodeOutcome::Sent) {
            $this->refuse($outcome);

            return;
        }

        $this->sentTo = (string) WhatsAppNumber::tenDigits($this->phone);
        $this->step = 'code';
        $this->sentAt = now()->getTimestamp();
        $this->otp = '';
        $this->resetValidation();
    }

    /** "Resend code": the same request to the same number, once the countdown has run out. */
    public function resend(RequestPhoneOtpAction $request): void
    {
        if ($this->step !== 'code') {
            return;
        }

        $this->phone = $this->sentTo;
        $wait = $this->resendIn();

        if ($wait > 0) {
            throw ValidationException::withMessages([
                'phone' => $wait > 60
                    ? 'Wait about '.(int) ceil($wait / 60).' minutes before asking for a new code.'
                    : "Wait {$wait} seconds before asking for a new code.",
            ]);
        }

        $this->sendCode($request);
    }

    public function changePhone(): void
    {
        $this->step = 'phone';
        $this->sentTo = '';
        $this->otp = '';
        $this->resetValidation();
    }

    /** "Create account" under a number that has none: seller registration with it filled in. */
    public function createAccount(): mixed
    {
        session()->flash(Register::PHONE_FROM_LOGIN, (string) WhatsAppNumber::tenDigits($this->phone));

        return $this->redirectRoute('seller.register', navigate: false);
    }

    public function verify(VerifyPhoneOtpAction $verify): mixed
    {
        $this->validateAndFocus(['otp' => ['required', 'digits:6']]);

        $this->ensureCanEnterCode();
        $this->countCodeEntry();

        try {
            $user = $verify->handle($this->sentTo, $this->otp, PhoneOtpPurpose::SellerSignIn);
        } catch (OtpRejectedException $e) {
            // The Action names the code field 'code'; here it is 'otp', as on Register.
            $field = $e->field === 'code' ? 'otp' : $e->field;
            $this->addError($field, $e->getMessage());
            $this->dispatch('crud-focus-invalid', field: $field);

            return null;
        }

        // The limits are counted on the number the code went to, not on an edited field.
        $this->phone = $this->sentTo;
        $this->clearCodeThrottles();

        // No "remember me": a one-off code must not become a long session.
        Auth::login($user);
        session()->regenerate();

        return $this->redirectRoute('seller.dashboard', navigate: false);
    }

    /** Seconds until "Resend code" works: the short pause, or the rate limit's own wait. */
    private function resendIn(): int
    {
        return max(0, $this->sentAt + self::RESEND_AFTER - now()->getTimestamp(), $this->codeSendWaitSeconds());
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

    /** @return array<string, string> */
    private function messages(): array
    {
        return [
            'phone.required' => 'Enter the mobile number on your account.',
            'phone.max' => self::BAD_NUMBER,
            'otp.required' => 'Enter the six-digit code we sent you.',
            'otp.digits' => 'The code is six digits.',
        ];
    }
}
