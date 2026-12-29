<?php

declare(strict_types=1);

namespace Modules\Customer\Account\Livewire;

use App\Actions\Auth\CheckPhoneOtpAction;
use App\Actions\Customer\Data\CustomerRegistrationData;
use App\Actions\Customer\RegisterCustomerAction;
use App\Enums\PhoneOtpPurpose;
use App\Exceptions\OtpRejectedException;
use App\WhatsApp\WhatsAppNumber;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Modules\Customer\Account\Livewire\Concerns\FocusesFirstInvalidField;
use Modules\Customer\Account\Livewire\Concerns\SendsRegisterCode;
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
 * Sign in offers two ways, mobile first (owner's decision 22/12/2026), each
 * its own child and neither with a password (owner, 29/12/2026): a code for
 * the mobile number (MobileCodeSignIn) or a code by email (OtpLogin). Creating
 * an account needs a code sent for the mobile typed (owner, 22/12/2026):
 * SendsRegisterCode sends it, register() checks it and makes the account.
 * "Continue with Google" is still not built.
 */
#[Layout('customer::layouts.app')]
#[Title('Sign in')]
final class LoginRegister extends Component
{
    use FocusesFirstInvalidField;
    use SendsRegisterCode;
    use ThrottlesCustomerSignup;
    use ThrottlesPhoneOtpLogin;
    use ValidatesCustomerRegistration;

    /** 'login' or 'register'. Drives the tabs and which rule set runs. */
    public string $mode = 'login';

    /** Sign in with 'mobile' (WhatsApp code) or 'email' (emailed code). In the address so links can pick one. */
    #[Url(except: 'mobile')]
    public string $via = 'mobile';

    public string $name = '';

    public string $email = '';

    public string $phone = '';

    public string $password = '';

    public string $passwordConfirmation = '';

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

    /** "Create account" from either sign-in side: that tab, with the number or the address filled in. */
    #[On('start-register')]
    public function startRegister(string $phone = '', ?string $email = null): void
    {
        $this->setMode('register');

        if ($email !== null) {
            $this->email = $email;

            return;
        }

        $this->phone = WhatsAppNumber::tenDigits($phone) ?? '';
    }

    /** The Mobile number | Email switch; anything but 'email' reads as mobile. */
    public function updatedVia(): void
    {
        $this->via = $this->via === 'email' ? 'email' : 'mobile';

        $this->resetValidation();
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
        session()->regenerate();

        return $this->redirect(app(ContinueAfterSignIn::class)->url($customer));
    }
}
