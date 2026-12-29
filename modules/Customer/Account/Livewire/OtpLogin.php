<?php

declare(strict_types=1);

namespace Modules\Customer\Account\Livewire;

use App\Actions\Auth\RequestEmailOtpAction;
use App\Actions\Auth\VerifyEmailOtpAction;
use App\Exceptions\OtpRejectedException;
use App\Support\BusinessName;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Modules\Customer\Account\Livewire\Concerns\FocusesFirstInvalidField;
use Modules\Customer\Account\Livewire\Concerns\ThrottlesOtpLogin;
use Modules\Customer\Shell\SignIn\ContinueAfterSignIn;

/**
 * The "Email" side of the Sign in tab: a code mailed to the address, no
 * password (owner, 29/12/2026). Two steps: the address, then the six digits.
 * Lives inside LoginRegister, which has already called arrive() for the page;
 * calling it again here could drop a purchase or booking waiting for sign-in.
 *
 * **It never says whether an account exists.** Step one always advances and
 * always shows the same sentence, because RequestEmailOtpAction is silent by
 * design. A screen that said "no account with that address" would turn this
 * form into a list of every registered customer.
 *
 * **It signs in, it does not sign up.** A code proves somebody can read an
 * inbox; it does not supply the name a new account needs. Creating one stays
 * with LoginRegister.
 */
final class OtpLogin extends Component
{
    use FocusesFirstInvalidField;
    use ThrottlesOtpLogin;

    /** 'email' while asking for the address, 'code' once one has been sent. */
    public string $step = 'email';

    public string $email = '';

    public string $code = '';

    /** How long the code the customer is holding stays good, for the copy. */
    public int $validMinutes = RequestEmailOtpAction::VALID_MINUTES;

    public function render(): View
    {
        return view('customer::account.otp-login');
    }

    public function sendCode(RequestEmailOtpAction $request): void
    {
        $this->validateAndFocus(
            ['email' => ['required', 'email', 'max:150']],
            [
                'email.required' => 'Enter the email address you registered with.',
                'email.email' => 'That does not look like a valid email address.',
                'email.max' => 'An email address cannot exceed 150 characters.',
            ],
            ['email'],
        );

        $this->ensureCanRequestCode();
        $this->countCodeRequest();

        $request->handle($this->email, request()->ip());

        $this->step = 'code';
        $this->reset('code');
        $this->resetValidation();

        session()->now(
            'success',
            'If that address has a '.BusinessName::current().' account, a sign-in code is on its way.',
        );
    }

    /** Back to step one, so a typo in the address is fixable without a reload. */
    public function changeEmail(): void
    {
        $this->step = 'email';
        $this->reset('code');
        $this->resetValidation();
    }

    public function verify(VerifyEmailOtpAction $verify): mixed
    {
        $this->validateAndFocus(
            ['code' => ['required', 'digits:6']],
            [
                'code.required' => 'Enter the six-digit code from your email.',
                'code.digits' => 'The code is six digits.',
            ],
            ['code'],
        );

        $this->ensureCanEnterCode();
        $this->countCodeEntry();

        try {
            $user = $verify->handle($this->email, $this->code);
        } catch (OtpRejectedException $e) {
            $this->addError($e->field, $e->getMessage());
            $this->dispatch('crud-focus-invalid', field: $e->field);

            return null;
        }

        $this->clearOtpThrottles();

        // No `remember` here: a code is a one-off from an inbox, and turning it
        // into a long-lived cookie would make a single forwarded email a
        // persistent session.
        Auth::login($user);
        session()->regenerate();

        return $this->redirect(app(ContinueAfterSignIn::class)->url($user));
    }
}
