<?php

declare(strict_types=1);

namespace Modules\Seller\Auth\Livewire;

use App\Enums\UserRole;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Seller sign-in. Throttled per email and IP so the panel cannot be used as a
 * password oracle, and a non-seller account is refused with the same message as
 * a wrong password — the form never reveals which accounts exist.
 */
#[Layout('seller-auth::layouts.guest')]
final class Login extends Component
{
    public string $email = '';

    public string $password = '';

    public bool $remember = false;

    public function render()
    {
        return view('seller-auth::login');
    }

    public function submit()
    {
        $this->validate(
            [
                'email' => ['required', 'email', 'max:150'],
                'password' => ['required', 'string'],
            ],
            [
                'email.required' => 'Enter the email address you registered with.',
                'email.email' => 'That does not look like a valid email address.',
                'password.required' => 'Enter your password.',
            ],
        );

        $this->ensureNotThrottled();

        if (! Auth::attempt($this->credentials(), $this->remember)) {
            RateLimiter::hit($this->throttleKey());

            $this->addError('email', 'Those credentials do not match our records.');
            $this->dispatch('crud-focus-invalid', field: 'email');

            return null;
        }

        RateLimiter::clear($this->throttleKey());
        session()->regenerate();

        return $this->redirectRoute('seller.dashboard', navigate: false);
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
            'email' => $this->email,
            'password' => $this->password,
            'role' => UserRole::Seller->value,
            'is_active' => true,
        ];
    }

    private function ensureNotThrottled(): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey(), maxAttempts: 5)) {
            return;
        }

        $seconds = RateLimiter::availableIn($this->throttleKey());

        throw ValidationException::withMessages([
            'email' => "Too many attempts. Try again in {$seconds} seconds.",
        ]);
    }

    private function throttleKey(): string
    {
        return 'seller-login:'.mb_strtolower($this->email).'|'.request()->ip();
    }
}
