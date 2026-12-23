<?php

declare(strict_types=1);

namespace Modules\Seller\Auth\Livewire;

use App\Actions\Auth\RequestEmailOtpAction;
use App\Actions\Auth\VerifyEmailOtpAction;
use App\Enums\EmailOtpPurpose;
use App\Exceptions\OtpRejectedException;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Modules\Seller\Auth\Livewire\Concerns\FocusesFirstInvalidField;
use Modules\Seller\Auth\Livewire\Concerns\ThrottlesEmailCode;

use function Illuminate\Support\defer;

/**
 * The "Email" side of the seller login (owner, 23/12/2026): a code mailed to
 * the address on the account, in place of the password. Lives in Login.
 *
 * The code is a SellerSignIn one, so a customer code opens nothing here. The
 * screen never says whether an address has a seller login: it always moves on
 * to the code, and every refused code reads the same. What the account may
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

    /** One sentence for every refusal: "expired" or "3 tries left" is only ever true of a real account. */
    private const BAD_CODE = 'That code is wrong or no longer valid. Check the latest email, or ask for a new code.';

    /** 'email' while asking for the address, 'code' once one was asked for. */
    #[Locked]
    public string $step = 'email';

    public string $email = '';

    public string $otp = '';

    /** The address the code was asked for. Verify reads this, never the editable field. */
    #[Locked]
    public string $sentTo = '';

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
        $this->validateAndFocus(['email' => ['required', 'string', 'email', 'max:150']]);
        $this->throttleCodeSend($this->email);

        // After the response: looking up the account, hashing and mailing take
        // longer for a real address, and that delay would give it away.
        [$email, $ip] = [$this->email, request()->ip()];
        defer(fn () => $request->handle($email, $ip, EmailOtpPurpose::SellerSignIn));

        $this->sentTo = $email;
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
        $this->otp = '';
        $this->resetValidation();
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
