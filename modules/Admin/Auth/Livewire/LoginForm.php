<?php

declare(strict_types=1);

namespace Modules\Admin\Auth\Livewire;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;

/** The /admin/login screen. Rate limited, and admin accounts only. */
#[Layout('cuba.layouts.guest')]
class LoginForm extends Component
{
    public string $email = '';

    public string $password = '';

    public bool $remember = false;

    public function render(): View
    {
        return view('admin::auth.login');
    }

    public function login(): mixed
    {
        $this->validate(
            [
                'email' => ['required', 'email'],
                'password' => ['required', 'string'],
            ],
            [
                'email.required' => 'Enter your email address.',
                'email.email' => 'That does not look like an email address.',
                'password.required' => 'Enter your password.',
            ],
        );

        $this->assertNotRateLimited();

        $user = User::query()->where('email', $this->email)->first();

        if ($user === null || ! Auth::attempt(
            ['email' => $this->email, 'password' => $this->password],
            $this->remember,
        )) {
            RateLimiter::hit($this->throttleKey());

            throw ValidationException::withMessages([
                'password' => 'Those details do not match our records.',
            ]);
        }

        // Role is checked after the password, so the panel never reveals who is an admin.
        if ($user->role !== UserRole::Admin || ! $user->canSignIn()) {
            Auth::logout();
            RateLimiter::hit($this->throttleKey());

            throw ValidationException::withMessages([
                'email' => 'This account cannot sign in to the admin panel.',
            ]);
        }

        RateLimiter::clear($this->throttleKey());
        session()->regenerate();

        return $this->redirectIntended(route('admin.dashboard'), navigate: false);
    }

    private function assertNotRateLimited(): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey(), 5)) {
            return;
        }

        $seconds = RateLimiter::availableIn($this->throttleKey());

        throw ValidationException::withMessages([
            'email' => "Too many attempts. Try again in {$seconds} seconds.",
        ]);
    }

    private function throttleKey(): string
    {
        return 'admin-login:'.strtolower($this->email).'|'.request()->ip();
    }
}
