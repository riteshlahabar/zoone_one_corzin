<?php

declare(strict_types=1);

namespace Modules\Seller\Auth\Livewire;

use App\Actions\Auth\RequestEmailOtpAction;
use App\Actions\Auth\VerifyEmailOtpAction;
use App\Enums\EmailCodeOutcome;
use App\Enums\EmailOtpPurpose;
use App\Exceptions\OtpRejectedException;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Modules\Seller\Auth\Livewire\Concerns\FocusesFirstInvalidField;
use Modules\Seller\Auth\Livewire\Concerns\ThrottlesEmailCode;

/**
 * The "Email" side of the seller login (owner, 23/12/2026): a code mailed to
 * the address on the account, in place of the password. Lives in Login.
 *
 * The code is a SellerSignIn one, so a customer code opens nothing here. An
 * address with no seller or staff login is told it is not registered (owner,
 * 29/12/2026), customers' and admins' too, and every lookup counts against the
 * rate limits, so addresses cannot be checked in bulk. What the account may
 * then open is for EnsureSellerRole and EnsureSellerApproved to say.
 */
final class EmailCodeSignIn extends Component
{
    use FocusesFirstInvalidField;
    use ThrottlesEmailCode;

    /** Seconds before "Resend code" works, so one tap cannot send a burst. */
    public const RESEND_AFTER = 30;

    /** On-screen order, for the scroll-to-first-invalid rule. */
    private const FIELD_ORDER = ['email', 'otp'];

    /** One sentence for every refused code. */
    private const BAD_CODE = 'That code is wrong or no longer valid. Check the latest email, or ask for a new code.';

    /** 'email' while asking for the address, 'code' once one was asked for. */
    #[Locked]
    public string $step = 'email';

    public string $email = '';

    public string $otp = '';

    /** The address the code was asked for. Verify reads this, never the editable field. */
    #[Locked]
    public string $sentTo = '';

    /** The last address tried has no seller login: offer Create account. */
    #[Locked]
    public bool $notRegistered = false;

    /** When the last code was asked for (Unix time), for the resend countdown. */
    #[Locked]
    public int $sentAt = 0;

    public function render(): View
    {
        return view('seller-auth::email-code-sign-in', [
            'resendWait' => $this->step === 'code' ? $this->resendIn() : 0,
        ]);
    }

    public function sendCode(RequestEmailOtpAction $request): void
    {
        $this->email = mb_strtolower(trim($this->email));
        $this->notRegistered = false;
        $this->validateAndFocus(['email' => ['required', 'string', 'email', 'max:150']]);
        $this->throttleCodeSend($this->email);

        $outcome = $request->handle($this->email, request()->ip(), EmailOtpPurpose::SellerSignIn);

        if ($outcome !== EmailCodeOutcome::Sent) {
            $this->refuse($outcome);

            return;
        }

        $this->sentTo = $this->email;
        $this->step = 'code';
        $this->sentAt = now()->getTimestamp();
        $this->otp = '';
        $this->resetValidation();
    }

    /** "Resend code": the same request to the same address, once the countdown has run out. */
    public function resend(RequestEmailOtpAction $request): void
    {
        if ($this->step !== 'code') {
            return;
        }

        $this->email = $this->sentTo;
        $wait = $this->resendIn();

        if ($wait > 0) {
            throw ValidationException::withMessages([
                'email' => $wait > 60
                    ? 'Wait about '.(int) ceil($wait / 60).' minutes before asking for a new code.'
                    : "Wait {$wait} seconds before asking for a new code.",
            ]);
        }

        $this->sendCode($request);
    }

    public function changeEmail(): void
    {
        $this->step = 'email';
        $this->sentTo = '';
        $this->notRegistered = false;
        $this->otp = '';
        $this->resetValidation();
    }

    /** "Create account" under an address that has none: seller registration with it filled in. */
    public function createAccount(): mixed
    {
        session()->flash(Register::EMAIL_FROM_LOGIN, mb_strtolower(trim($this->email)));

        return $this->redirectRoute('seller.register', navigate: false);
    }

    public function verify(VerifyEmailOtpAction $verify): mixed
    {
        if ($this->step !== 'code') {
            return null;
        }

        $this->validateAndFocus(['otp' => ['required', 'digits:6']]);
        $this->throttleCodeEntry($this->sentTo);

        try {
            $user = $verify->handle($this->sentTo, $this->otp, EmailOtpPurpose::SellerSignIn);
        } catch (OtpRejectedException $e) {
            // 'email' is only named after the right code, for an account that may no longer sign in.
            [$field, $message] = $e->field === 'email' ? ['email', $e->getMessage()] : ['otp', self::BAD_CODE];
            $this->addError($field, $message);
            $this->dispatch('crud-focus-invalid', field: $field);

            return null;
        }

        $this->clearCodeThrottles($this->sentTo);

        // No "remember me": a one-off code must not become a long session.
        Auth::login($user);
        session()->regenerate();

        return $this->redirectRoute('seller.dashboard', navigate: false);
    }

    /** Seconds until "Resend code" works: the short pause, or the rate limit's own wait. */
    private function resendIn(): int
    {
        return max(0, $this->sentAt + self::RESEND_AFTER - now()->getTimestamp(), $this->codeSendWaitSeconds($this->sentTo));
    }

    private function refuse(EmailCodeOutcome $outcome): void
    {
        $this->notRegistered = $outcome === EmailCodeOutcome::NotRegistered;

        $this->addError('email', $outcome === EmailCodeOutcome::SwitchedOff
            ? 'This account is switched off. Please contact support.'
            : 'This email address is not registered. Please create your seller account first, then sign in.');
        $this->dispatch('crud-focus-invalid', field: 'email');
    }

    /** @return array<string, string> */
    private function messages(): array
    {
        return [
            'email.required' => 'Enter the email address you registered with.',
            'email.email' => 'That does not look like a valid email address.',
            'email.max' => 'An email address cannot exceed 150 characters.',
            'otp.required' => 'Enter the six-digit code from your email.',
            'otp.digits' => 'The code is six digits.',
        ];
    }
}
