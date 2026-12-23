<?php

declare(strict_types=1);

namespace Modules\Seller\Auth\Livewire;

use App\Actions\Auth\RequestSellerPasswordResetAction;
use App\Actions\Auth\ResetSellerPasswordAction;
use App\Exceptions\OtpRejectedException;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Modules\Seller\Auth\Livewire\Concerns\FocusesFirstInvalidField;
use Modules\Seller\Auth\Livewire\Concerns\ThrottlesPasswordReset;

use function Illuminate\Support\defer;

/**
 * Vendor password reset: the registered email, then the mailed code together
 * with the new password. Nothing on the screen ever says whether the address
 * has an account, and a finished reset goes back to the login, not into the
 * panel.
 */
#[Layout('seller-auth::layouts.partner', ['title' => 'Reset Password'])]
final class ForgotPassword extends Component
{
    use FocusesFirstInvalidField;
    use ThrottlesPasswordReset;

    /** On-screen order, for the scroll-to-first-invalid rule. */
    private const FIELD_ORDER = ['email', 'code', 'password', 'passwordConfirmation'];

    public string $email = '';

    /** The address a code was asked for; empty until then. Set by the server only. */
    #[Locked]
    public string $requestedEmail = '';

    public string $code = '';

    public string $password = '';

    public string $passwordConfirmation = '';

    public function render(): View
    {
        return view('seller-auth::forgot-password', [
            'validMinutes' => RequestSellerPasswordResetAction::VALID_MINUTES,
        ]);
    }

    public function sendCode(RequestSellerPasswordResetAction $request): void
    {
        $this->validateAndFocus(['email' => ['required', 'email', 'max:150']]);

        $email = mb_strtolower(trim($this->email));
        $this->throttleCodeRequest($email);

        // After the response: looking up the account, hashing and mailing take
        // longer for a real address, and that delay would give it away.
        defer(fn () => $request->handle($email));

        $this->requestedEmail = $email;
        $this->resetValidation();
    }

    /** Back to the first step, to correct the address or ask for a new code. */
    public function changeEmail(): void
    {
        $this->reset('requestedEmail', 'code', 'password', 'passwordConfirmation');
        $this->resetValidation();
    }

    public function resetPassword(ResetSellerPasswordAction $reset): mixed
    {
        if ($this->requestedEmail === '') {
            return null;
        }

        $this->validateAndFocus([
            'code' => ['required', 'digits:6'],
            'password' => Register::PASSWORD_RULES,
            'passwordConfirmation' => ['required', 'same:password'],
        ]);

        $this->throttleCodeEntry($this->requestedEmail);

        try {
            $reset->handle($this->requestedEmail, $this->code, $this->password, session()->getId());
        } catch (OtpRejectedException $e) {
            $this->addError($e->field, $e->getMessage());
            $this->dispatch('crud-focus-invalid', field: $e->field);

            return null;
        }

        session()->flash('success', 'Your password has been changed. Sign in with your new password.');

        return $this->redirectRoute('seller.login', ['via' => 'email'], navigate: false);
    }

    /** @return array<string, string> */
    private function messages(): array
    {
        return [
            'email.required' => 'Enter the email address you registered with.',
            'email.email' => 'That does not look like a valid email address.',
            'email.max' => 'An email address cannot exceed 150 characters.',
            'code.required' => 'Enter the six-digit code from your email.',
            'code.digits' => 'The code is six digits.',
            'password.required' => 'Enter a new password.',
            'password.min' => 'A password needs at least 8 characters.',
            'passwordConfirmation.required' => 'Repeat the new password to confirm it.',
            'passwordConfirmation.same' => 'The two passwords do not match.',
        ];
    }
}
