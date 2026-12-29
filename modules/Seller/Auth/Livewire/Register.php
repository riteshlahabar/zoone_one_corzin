<?php

declare(strict_types=1);

namespace Modules\Seller\Auth\Livewire;

use App\Actions\Auth\CheckPhoneOtpAction;
use App\Actions\Auth\RequestRegisterPhoneOtpAction;
use App\Actions\Seller\Data\SellerRegistrationData;
use App\Actions\Seller\RegisterSellerAction;
use App\Enums\PhoneOtpPurpose;
use App\Exceptions\OtpRejectedException;
use App\Exceptions\RegistrationBlockedException;
use App\Repositories\Contracts\BusinessSettingRepositoryContract;
use App\WhatsApp\WhatsAppNumber;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Modules\Seller\Auth\Livewire\Concerns\ThrottlesRegistrationCode;
use Modules\Seller\Auth\Livewire\Concerns\ValidatesRegistration;

/**
 * Seller registration: owner name, mobile, email, password and terms.
 *
 * Two steps on one screen. The first submit validates the details and sends a
 * six-digit code on WhatsApp to the mobile, and the same code to the email;
 * the second checks the code and creates the owner account, signs the owner
 * in and lands on /seller/status. The code is bound to the number it went to
 * ($sentTo, locked): a different number needs a new code.
 */
#[Layout('seller-auth::layouts.partner', ['title' => 'Create Seller Account'])]
final class Register extends Component
{
    use ThrottlesRegistrationCode;
    use ValidatesRegistration;

    /** Seconds before "Resend code" works, so one tap cannot send a burst. */
    public const RESEND_AFTER = 30;

    /** Session flash: a number the login found no account for, to start this form with. */
    public const PHONE_FROM_LOGIN = 'seller_register_phone';

    /** The same for an email address. */
    public const EMAIL_FROM_LOGIN = 'seller_register_email';

    public string $ownerName = '';

    public string $phone = '';

    public string $email = '';

    public string $password = '';

    public bool $acceptTerms = false;

    /** True once a code was sent and the verification box is open. */
    #[Locked]
    public bool $otpSent = false;

    public string $otp = '';

    /** The 10-digit number the code went to. Verify and create read this, never the field. */
    #[Locked]
    public string $sentTo = '';

    /** When the last code was sent (Unix time), for the resend countdown. */
    #[Locked]
    public int $sentAt = 0;

    public function mount(): void
    {
        $this->phone = WhatsAppNumber::tenDigits((string) session(self::PHONE_FROM_LOGIN)) ?? '';
        $this->email = (string) session(self::EMAIL_FROM_LOGIN);
    }

    public function render(): View
    {
        // Admin → Business settings can close self-signup; checked on every
        // render, so a form opened before the switch closes on its next submit.
        if (! $this->signupOpen()) {
            return view('seller-auth::register-closed');
        }

        return view('seller-auth::register', [
            'maskedPhone' => WhatsAppNumber::masked($this->sentTo),
            'resendWait' => $this->otpSent ? $this->resendIn() : 0,
        ]);
    }

    /** Back from the verification box to edit the details; any change needs a new code. */
    public function backToDetails(): void
    {
        $this->otpSent = false;
        $this->sentTo = '';
        $this->otp = '';
        $this->resetErrorBag('otp');
    }

    public function submit(): mixed
    {
        if (! $this->signupOpen()) {
            return null;
        }

        if (! $this->otpSent) {
            $this->sendCode();

            return null;
        }

        return $this->verifyAndCreate();
    }

    /** "Resend code": the same send, once the countdown has run out. */
    public function resend(): void
    {
        if (! $this->signupOpen() || ! $this->otpSent) {
            return;
        }

        $wait = $this->resendIn();

        if ($wait > 0) {
            throw ValidationException::withMessages([
                'otp' => $wait > 60
                    ? 'Wait about '.(int) ceil($wait / 60).' minutes before asking for a new code.'
                    : "Wait {$wait} seconds before asking for a new code.",
            ]);
        }

        $this->sendCode();
    }

    /** Seconds until "Resend code" works: the short pause, or the rate limit's own wait. */
    private function resendIn(): int
    {
        return max(0, $this->sentAt + self::RESEND_AFTER - now()->getTimestamp(), $this->codeSendWaitSeconds());
    }

    private function sendCode(): void
    {
        $this->validateAndFocus($this->rules());
        $this->ensureNotThrottled();
        $this->ensureCanSendCode();
        $this->countCodeSend();

        app(RequestRegisterPhoneOtpAction::class)
            ->handle($this->phone, mb_strtolower(trim($this->email)), request()->ip(), PhoneOtpPurpose::SellerRegister);

        $this->sentTo = (string) WhatsAppNumber::tenDigits($this->phone);
        $this->sentAt = now()->getTimestamp();
        $this->otpSent = true;
        $this->otp = '';
        $this->resetValidation();
    }

    private function verifyAndCreate(): mixed
    {
        // The details again: a mobile or email taken since the code was sent is refused here.
        $this->validateAndFocus($this->rules());

        if (WhatsAppNumber::tenDigits($this->phone) !== $this->sentTo) {
            $this->backToDetails();
            $this->addError('phone', 'The mobile number was changed after the code was sent. Tap "Create Seller Account" to get a code on the new number.');
            $this->dispatch('crud-focus-invalid', field: 'phone');

            return null;
        }

        $this->validateAndFocus(['otp' => ['required', 'digits:6']]);
        // Before the code is used up, so a connection at its signup limit keeps the code.
        $this->ensureNotThrottled();
        $this->ensureCanEnterCode();
        $this->countCodeEntry();

        try {
            app(CheckPhoneOtpAction::class)->handle($this->sentTo, $this->otp, PhoneOtpPurpose::SellerRegister);
        } catch (OtpRejectedException $e) {
            $this->addError('otp', $e->getMessage());
            $this->dispatch('crud-focus-invalid', field: 'otp');

            return null;
        }

        $this->clearCodeThrottles();

        return $this->createAccount();
    }

    private function createAccount(): mixed
    {
        try {
            $account = app(RegisterSellerAction::class)->handle(SellerRegistrationData::fromArray([
                'owner_name' => $this->ownerName,
                'email' => $this->email,
                'phone' => $this->sentTo,
                'password' => $this->password,
            ]));
        } catch (RegistrationBlockedException $e) {
            $this->backToDetails();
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
     * Checked before a code is sent too, so a blocked connection costs no message.
     */
    private function ensureNotThrottled(): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey(), maxAttempts: 5)) {
            return;
        }

        $minutes = (int) ceil(RateLimiter::availableIn($this->throttleKey()) / 60);
        $this->backToDetails();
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
