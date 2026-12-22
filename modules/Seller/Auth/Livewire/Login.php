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
 * Vendor sign-in with email or mobile number. Throttled per identifier and IP
 * so the panel cannot be used as a password oracle, and a non-seller account
 * is refused with the same message as a wrong password — the form never
 * reveals which accounts exist.
 */
#[Layout('seller-auth::layouts.partner', ['title' => 'Vendor Login'])]
final class Login extends Component
{
    /** Email address or 10-digit mobile number. */
    public string $login = '';

    public string $password = '';

    public bool $remember = false;

    public function render()
    {
        return view('seller-auth::login');
    }

    public function submit()
    {
        $this->validateAndFocus();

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

    private function validateAndFocus(): void
    {
        try {
            $this->validate(
                [
                    'login' => ['required', 'string', 'max:150', function (string $attribute, mixed $value, \Closure $fail): void {
                        if (! $this->isEmail() && $this->mobile() === null) {
                            $fail('Enter a valid email address or a 10-digit mobile number.');
                        }
                    }],
                    'password' => ['required', 'string'],
                ],
                [
                    'login.required' => 'Enter the email address or mobile number you registered with.',
                    'login.max' => 'That is too long for an email address or mobile number.',
                    'password.required' => 'Enter your password.',
                ],
            );
        } catch (ValidationException $e) {
            $first = $e->validator->errors()->has('login') ? 'login' : 'password';
            $this->dispatch('crud-focus-invalid', field: $first);

            throw $e;
        }
    }

    /**
     * The role is part of the credentials, not a check after signing in, so a
     * customer or admin password never opens a seller session at all.
     *
     * @return array<string, mixed>
     */
    private function credentials(): array
    {
        $identity = $this->isEmail()
            ? ['email' => mb_strtolower(trim($this->login))]
            : ['phone' => $this->mobile()];

        return [
            ...$identity,
            'password' => $this->password,
            // The owner or a staff user; a list is matched with whereIn.
            'role' => UserRole::sellerLogins(),
            'is_active' => true,
        ];
    }

    private function isEmail(): bool
    {
        return filter_var(trim($this->login), FILTER_VALIDATE_EMAIL) !== false;
    }

    /** The last 10 digits of a typed mobile (+91, spaces and dashes allowed), or null. */
    private function mobile(): ?string
    {
        $digits = preg_replace('/\D+/', '', $this->login) ?? '';
        $digits = strlen($digits) === 12 && str_starts_with($digits, '91') ? substr($digits, 2) : $digits;

        return preg_match('/^[6-9][0-9]{9}$/', $digits) === 1 ? $digits : null;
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
