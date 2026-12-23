<?php

declare(strict_types=1);

namespace Modules\Seller\Auth\Livewire;

use App\Enums\UserRole;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Modules\Seller\Auth\Livewire\Concerns\FocusesFirstInvalidField;

/**
 * Vendor sign-in, two ways, mobile first, like the customer one (owner,
 * 22/12/2026): a code on WhatsApp (the MobileCodeSignIn child) or email and
 * password here. The password form is throttled per email and IP so the panel
 * cannot be used as a password oracle, and a non-seller account is refused
 * with the same message as a wrong password, so it never says which exist.
 */
#[Layout('seller-auth::layouts.partner', ['title' => 'Vendor Login'])]
final class Login extends Component
{
    use FocusesFirstInvalidField;

    /** On-screen order, for the scroll-to-first-invalid rule. */
    private const FIELD_ORDER = ['login', 'password'];

    /** Sign in with 'mobile' (WhatsApp code) or 'email' (password). In the address so links can pick one. */
    #[Url(except: 'mobile')]
    public string $via = 'mobile';

    /** The email address. EnsureSellerRole puts its refusal under this name too. */
    public string $login = '';

    public string $password = '';

    public bool $remember = false;

    /** Not updatedVia(): that would wipe the refusal EnsureSellerRole sent along. */
    public function mount(): void
    {
        $this->keepKnownVia();
    }

    public function render(): View
    {
        return view('seller-auth::login');
    }

    /** The Mobile number | Email switch. */
    public function updatedVia(): void
    {
        $this->keepKnownVia();
        $this->resetValidation();
        $this->reset('password');
    }

    public function submit(): mixed
    {
        // Only the email form calls this, so its messages must stay on screen.
        $this->via = 'email';
        $this->login = trim($this->login);
        $this->validateAndFocus([
            'login' => ['required', 'string', 'email', 'max:150'],
            'password' => ['required', 'string'],
        ]);

        $this->ensureNotThrottled();

        if (! Auth::attempt($this->credentials(), $this->remember)) {
            RateLimiter::hit($this->throttleKey());

            $this->addError('login', 'Those credentials do not match our records.');
            $this->dispatch('crud-focus-invalid', field: 'login');

            return null;
        }

        RateLimiter::clear($this->throttleKey());
        session()->regenerate();

        return $this->redirectRoute('seller.dashboard', navigate: false);
    }

    /** Anything but 'email' reads as mobile. */
    private function keepKnownVia(): void
    {
        $this->via = $this->via === 'email' ? 'email' : 'mobile';
    }

    /**
     * The role is part of the credentials, not a check after signing in, so a
     * customer or admin password never opens a seller session at all.
     *
     * @return array<string, mixed>
     */
    private function credentials(): array
    {
        return [
            'email' => mb_strtolower($this->login),
            'password' => $this->password,
            // The owner or a staff user; a list is matched with whereIn.
            'role' => UserRole::sellerLogins(),
            'is_active' => true,
        ];
    }

    /** @return array<string, string> */
    private function messages(): array
    {
        return [
            'login.required' => 'Enter the email address you registered with.',
            'login.email' => 'That does not look like a valid email address.',
            'login.max' => 'An email address cannot exceed 150 characters.',
            'password.required' => 'Enter your password.',
        ];
    }

    private function ensureNotThrottled(): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey(), maxAttempts: 5)) {
            return;
        }

        $seconds = RateLimiter::availableIn($this->throttleKey());

        throw ValidationException::withMessages([
            'login' => "Too many attempts. Try again in {$seconds} seconds.",
        ]);
    }

    private function throttleKey(): string
    {
        return 'seller-login:'.mb_strtolower(trim($this->login)).'|'.request()->ip();
    }
}
