<?php

declare(strict_types=1);

namespace Modules\Customer\Account\Livewire;

use App\Actions\Customer\Data\CustomerRegistrationData;
use App\Actions\Customer\RegisterCustomerAction;
use App\Enums\UserRole;
use App\WhatsApp\WhatsAppNumber;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Modules\Customer\Account\Livewire\Concerns\FocusesFirstInvalidField;
use Modules\Customer\Account\Livewire\Concerns\ThrottlesCustomerLogin;
use Modules\Customer\Account\Livewire\Concerns\ThrottlesCustomerSignup;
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
 * an account stays here: a code proves somebody can read a phone or an inbox,
 * not what to call them. "Continue with Google" is still not built.
 */
#[Layout('customer::layouts.app')]
#[Title('Sign in')]
final class LoginRegister extends Component
{
    use FocusesFirstInvalidField;
    use ThrottlesCustomerLogin;
    use ThrottlesCustomerSignup;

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

        $this->resetValidation();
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

    public function register(): mixed
    {
        $this->phone = trim($this->phone);
        $this->validateAndFocus(
            $this->registerRules(),
            $this->registerMessages(),
            ['phone', 'name', 'email', 'password', 'passwordConfirmation'],
        );

        $this->ensureSignupNotThrottled();

        // The role and the active flag are the Action's to set, never a posted
        // field — see App\Actions\Customer\Data\CustomerRegistrationData.
        $customer = app(RegisterCustomerAction::class)->handle(
            CustomerRegistrationData::fromArray([
                'name' => $this->name,
                'email' => $this->email,
                'phone' => $this->phone,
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

    /** @return array<string, mixed> */
    private function registerRules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')],
            // Unique among customers only: a seller's number may also shop.
            'phone' => ['required', 'string', 'regex:/^[6-9][0-9]{9}$/',
                Rule::unique('users', 'phone')->where('role', UserRole::Customer->value)],
            'password' => ['required', 'string', 'min:8', 'same:passwordConfirmation'],
            'passwordConfirmation' => ['required', 'string'],
        ];
    }

    /** @return array<string, string> */
    private function registerMessages(): array
    {
        return [
            'name.required' => 'Please enter your full name.',
            'name.max' => 'Your name cannot exceed 150 characters.',
            'email.required' => 'Please enter the email address you want to sign in with.',
            'email.email' => 'That does not look like a valid email address.',
            'email.unique' => 'An account already uses that email address. Sign in instead.',
            'email.max' => 'An email address cannot exceed 150 characters.',
            'phone.required' => 'Enter your 10-digit mobile number. Sign-in codes come to it on WhatsApp.',
            'phone.regex' => 'Enter a 10-digit mobile number starting with 6, 7, 8 or 9.',
            'phone.unique' => 'An account already uses that mobile number. Sign in instead.',
            'password.required' => 'Please choose a password.',
            'password.min' => 'A password needs at least 8 characters.',
            'password.same' => 'The two passwords do not match.',
            'passwordConfirmation.required' => 'Repeat the password to confirm it.',
        ];
    }
}
