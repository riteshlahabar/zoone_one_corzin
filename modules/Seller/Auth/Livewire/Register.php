<?php

declare(strict_types=1);

namespace Modules\Seller\Auth\Livewire;

use App\Actions\Seller\Data\SellerRegistrationData;
use App\Actions\Seller\RegisterSellerAction;
use App\Exceptions\RegistrationBlockedException;
use App\Repositories\Contracts\BusinessSettingRepositoryContract;
use App\Support\Pincode;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Modules\Seller\Auth\Livewire\Concerns\ValidatesRegistration;

/**
 * Vendor registration, client design: owner, mobile, email, what the store
 * lists (the Product / Services / Both super-category), business name,
 * address + pincode, business category, password and terms.
 *
 * Two steps on one screen. The first submit validates the details and opens
 * the verification box; the second checks the code and creates the owner
 * account and a Pending store, then signs the owner in and lands on
 * /seller/status. The code is a fixed value from config/seller.php until an
 * SMS or mail sender is wired in.
 */
#[Layout('seller-auth::layouts.partner', ['title' => 'Create Vendor Account'])]
final class Register extends Component
{
    use ValidatesRegistration;

    public string $ownerName = '';

    public string $phone = '';

    public string $email = '';

    public string $password = '';

    public bool $acceptTerms = false;

    /** True once the details passed and the verification box is open. */
    public bool $otpSent = false;

    public string $otp = '';

    /** Filled from the centroid once the pincode is six valid digits. */
    public function render(): View
    {
        // Admin → Business settings can close self-signup; checked on every
        // render, so a form opened before the switch closes on its next submit.
        if (! $this->signupOpen()) {
            return view('seller-auth::register-closed');
        }

        return view('seller-auth::register');
    }

    /** A new business type has its own categories; the old pick no longer applies. */
    /** Back from the verification box to edit the details. */
    public function backToDetails(): void
    {
        $this->otpSent = false;
        $this->otp = '';
        $this->resetErrorBag('otp');
    }

    public function submit(): mixed
    {
        if (! $this->signupOpen()) {
            return null;
        }

        if (! $this->otpSent) {
            $this->validateAndFocus($this->rules());
            $this->otpSent = true;

            return null;
        }

        $this->validateAndFocus([...$this->rules(), 'otp' => ['required', 'string']]);

        if (! hash_equals((string) config('seller.registration_otp'), trim($this->otp))) {
            $this->addError('otp', 'That verification code is not correct.');
            $this->dispatch('crud-focus-invalid', field: 'otp');

            return null;
        }

        return $this->createAccount();
    }

    private function createAccount(): mixed
    {
        $this->ensureNotThrottled();

        try {
            $account = app(RegisterSellerAction::class)->handle(SellerRegistrationData::fromArray([
                'owner_name' => $this->ownerName,
                'email' => $this->email,
                'phone' => $this->phone,
                'password' => $this->password,
            ]));
        } catch (RegistrationBlockedException $e) {
            $this->otpSent = false;
            $this->addError('email', $e->getMessage());

            return null;
        }

        // Counted on success alone: "how many accounts may one connection open".
        RateLimiter::hit($this->throttleKey(), decaySeconds: 3600);

        Auth::login($account->owner);
        session()->regenerate();

        // The account status screen: it says what to do next (KYC first).
        return $this->redirectRoute('seller.status', navigate: false);
    }

    private function signupOpen(): bool
    {
        return app(BusinessSettingRepositoryContract::class)->current()->seller_signup_enabled;
    }

    /**
     * Keyed by IP alone: a signup has no account to key on. Five new stores an
     * hour from one connection is above honest use and below an account factory.
     */
    private function ensureNotThrottled(): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey(), maxAttempts: 5)) {
            return;
        }

        $minutes = (int) ceil(RateLimiter::availableIn($this->throttleKey()) / 60);
        $this->otpSent = false;
        $this->dispatch('crud-focus-invalid', field: 'email');

        throw ValidationException::withMessages([
            'email' => "Several accounts have already been registered from here. Try again in {$minutes} minutes.",
        ]);
    }

    private function throttleKey(): string
    {
        return 'seller-register:'.request()->ip();
    }
}
