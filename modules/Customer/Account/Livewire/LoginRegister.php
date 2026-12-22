<?php

declare(strict_types=1);

namespace Modules\Customer\Account\Livewire;

use App\Actions\Auth\CheckPhoneOtpAction;
use App\Actions\Customer\Data\CustomerRegistrationData;
use App\Actions\Customer\RegisterCustomerAction;
use App\Enums\PhoneOtpPurpose;
use App\Enums\UserRole;
use App\Exceptions\OtpRejectedException;
use App\WhatsApp\WhatsAppNumber;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Modules\Customer\Account\Livewire\Concerns\FocusesFirstInvalidField;
use Modules\Customer\Account\Livewire\Concerns\SendsRegisterCode;
use Modules\Customer\Account\Livewire\Concerns\ThrottlesCustomerLogin;
use Modules\Customer\Account\Livewire\Concerns\ThrottlesCustomerSignup;
use Modules\Customer\Account\Livewire\Concerns\ThrottlesPhoneOtpLogin;
use Modules\Customer\Account\Livewire\Concerns\ValidatesCustomerRegistration;
use Modules\Customer\Shell\SignIn\ContinueAfterSignIn;
use Modules\Customer\Shell\SignIn\PendingBooking;
use Modules\Customer\Shell\SignIn\PendingPurchase;
use Modules\Customer\Shell\SignIn\ReturnAfterSignIn;

/**
 * Sign in and create an account — one screen with two tabs, as the design has
 * it (`zoone_one_customer_login_registration.html`).
 *
 * Throttling, the credentials array and the session regeneration mirror
 * modules/Seller/Auth/Livewire/Login.php exactly, which is the point: the
 * storefront must not be a softer front door than the panel.
 *
 * Sign in offers two ways, mobile first (owner's decision 22/12/2026): a
 * code on WhatsApp (the MobileCodeSignIn child) or email and password here,
 * with the emailed code at `/login/code` for a forgotten password. Creating
 * an account needs a code on WhatsApp to the mobile typed (owner, 22/12/2026):
 * SendsRegisterCode sends it, register() checks it and makes the account.
 * "Continue with Google" is still not built.
 */
#[Layout('customer::layouts.app')]
#[Title('Sign in')]
final class LoginRegister extends Component
{
    use FocusesFirstInvalidField;
    use SendsRegisterCode;
    use ThrottlesCustomerLogin;
    use ThrottlesCustomerSignup;
    use ThrottlesPhoneOtpLogin;
    use ValidatesCustomerRegistration;

    /** 'login' or 'register'. Drives the tabs and which rule set runs. */
    public string $mode = 'login';

    /** Sign in with 'mobile' (WhatsApp code) or 'email' (password). In the address so links can pick one. */
    #[Url(except: 'mobile')]
    public string $via = 'mobile';

    public string $name = '';

    public string $email = '';

    public string $phone = '';

    public string $password = '';

    public string $passwordConfirmation = '';

    public bool $remember = false;

    public function mount(ReturnAfterSignIn $return): void
    {
        $return->arrive();
        $this->updatedVia();
    }

    public function render(): View
    {
        return view('customer::account.login', [
            'buying' => app(PendingPurchase::class)->isWaiting(),
            'booking' => app(PendingBooking::class)->isWaiting(),
        ]);
    }

    public function setMode(string $mode): void
    {
        $this->mode = $mode === 'register' ? 'register' : 'login';

        // Back to the details form: the passwords go, so a code sent before must be asked for again.
        $this->changeDetails();
        $this->reset('password', 'passwordConfirmation');
    }

    /** "Create account" from the mobile sign-in: that tab, with the number filled in. */
    #[On('start-register')]
    public function startRegister(string $phone = ''): void
    {
        $this->setMode('register');
        $this->phone = WhatsAppNumber::tenDigits($phone) ?? '';
    }

    /** The Mobile number | Email switch; anything but 'email' reads as mobile. */
    public function updatedVia(): void
    {
        $this->via = $this->via === 'email' ? 'email' : 'mobile';

        $this->resetValidation();
        $this->reset('password');
    }

    public function signIn(): mixed
    {
        // Only the email form calls this, so its messages must stay on screen.
        $this->via = 'email';
        $this->validateAndFocus($this->signInRules(), $this->signInMessages(), ['email', 'password']);

        $this->ensureNotThrottled();

        if (! Auth::attempt($this->credentials(), $this->remember)) {
            RateLimiter::hit($this->throttleKey());

            // The same message whether the password was wrong or the account is
            // a seller's, an admin's, deactivated or absent. The form is not an
            // oracle for which addresses exist.
            $this->addError('email', 'Those credentials do not match our records.');
            $this->dispatch('crud-focus-invalid', field: 'email');

            return null;
        }

        RateLimiter::clear($this->throttleKey());
        session()->regenerate();

        return $this->redirect(app(ContinueAfterSignIn::class)->url(Auth::user()));
    }

    /**
     * Create account, step two: the code sent to the number, then the account.
     * Nothing is made on a wrong, expired or used-up code, or when the number
     * or email has been taken since the code was sent.
     */
    public function register(CheckPhoneOtpAction $check): mixed
    {
        if ($this->registerStep !== 'code' || $this->codeSentTo === '') {
            $this->dispatch('crud-focus-invalid', field: 'phone');

            throw ValidationException::withMessages(['phone' => 'Tap "Send code on WhatsApp" to get your code first.']);
        }

        $this->validateAndFocus(
            ['code' => ['required', 'digits:6']],
            ['code.required' => 'Enter the six-digit code we sent you.', 'code.digits' => 'The code is six digits.'],
            ['code'],
        );

        // The code belongs to the number it went to; a crafted request may edit $phone.
        $this->phone = $this->codeSentTo;

        try {
            $this->validateRegistration();
        } catch (ValidationException $e) {
            $this->registerStep = 'details';

            throw $e;
        }

        $this->ensureSignupNotThrottled();
        $this->ensureCanEnterPhoneCode();
        $this->countPhoneCodeEntry();

        try {
            $check->handle($this->codeSentTo, $this->code, PhoneOtpPurpose::Register);
        } catch (OtpRejectedException $e) {
            $this->addError('code', $e->getMessage());
            $this->dispatch('crud-focus-invalid', field: 'code');

            return null;
        }

        $this->clearPhoneOtpThrottles();

        // The role and the active flag are the Action's to set, never a posted
        // field — see App\Actions\Customer\Data\CustomerRegistrationData.
        $customer = app(RegisterCustomerAction::class)->handle(
            CustomerRegistrationData::fromArray([
                'name' => $this->name,
                'email' => $this->email,
                'phone' => $this->codeSentTo,
                'password' => $this->password,
            ]),
        );

        $this->countSignup();

        Auth::login($customer);

        // The sign-in key, not the signup one: a brand-new account must not
        // inherit a lockout that an attacker earned against this address.
        RateLimiter::clear($this->throttleKey());
        session()->regenerate();

        return $this->redirect(app(ContinueAfterSignIn::class)->url($customer));
    }

    /**
     * The role and the active flag are part of the credentials, not a check
     * after the fact, so a seller or admin password never opens a customer
     * session at all.
     *
     * @return array<string, mixed>
     */
    private function credentials(): array
    {
        return [
            'email' => mb_strtolower(trim($this->email)),
            'password' => $this->password,
            'role' => UserRole::Customer->value,
            'is_active' => true,
        ];
    }

    /** @return array<string, mixed> */
    private function signInRules(): array
    {
        return [
            'email' => ['required', 'email', 'max:150'],
            'password' => ['required', 'string'],
        ];
    }

    /** @return array<string, string> */
    private function signInMessages(): array
    {
        return [
            'email.required' => 'Enter the email address you registered with.',
            'email.email' => 'That does not look like a valid email address.',
            'email.max' => 'An email address cannot exceed 150 characters.',
            'password.required' => 'Enter your password.',
        ];
    }
}
