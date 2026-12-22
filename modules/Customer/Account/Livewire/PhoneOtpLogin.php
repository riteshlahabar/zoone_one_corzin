<?php

declare(strict_types=1);

namespace Modules\Customer\Account\Livewire;

use App\Actions\Auth\RequestPhoneOtpAction;
use App\Actions\Auth\VerifyPhoneOtpAction;
use App\Exceptions\OtpRejectedException;
use App\Support\BusinessName;
use App\WhatsApp\WhatsAppNumber;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;
use Modules\Customer\Account\Livewire\Concerns\FocusesFirstInvalidField;
use Modules\Customer\Account\Livewire\Concerns\ThrottlesPhoneOtpLogin;
use Modules\Customer\Shell\SignIn\ContinueAfterSignIn;
use Modules\Customer\Shell\SignIn\ReturnAfterSignIn;

/**
 * Sign in with a code sent on WhatsApp to the mobile number on the account;
 * when WhatsApp is down the code goes to the account's email instead.
 *
 * Like OtpLogin it never says whether an account exists: step one always
 * advances with the same sentence, which names both places the code may go.
 * It signs in only; creating an account stays with LoginRegister.
 */
#[Layout('customer::layouts.app')]
#[Title('Sign in with WhatsApp')]
final class PhoneOtpLogin extends Component
{
    use FocusesFirstInvalidField;
    use ThrottlesPhoneOtpLogin;

    /** 'phone' while asking for the number, 'code' once one has been sent. */
    #[Locked]
    public string $step = 'phone';

    public string $phone = '';

    public string $code = '';

    public int $validMinutes = RequestPhoneOtpAction::VALID_MINUTES;

    public function mount(ReturnAfterSignIn $return): void
    {
        $return->arrive();
    }

    public function render(): View
    {
        return view('customer::account.phone-otp-login');
    }

    public function sendCode(RequestPhoneOtpAction $request): void
    {
        $this->phone = trim($this->phone);
        $this->validateAndFocus(
            ['phone' => ['required', 'string', 'max:16', function (string $attribute, mixed $value, \Closure $fail): void {
                if (WhatsAppNumber::tenDigits((string) $value) === null) {
                    $fail('Enter a 10-digit mobile number starting with 6, 7, 8 or 9.');
                }
            }]],
            [
                'phone.required' => 'Enter the mobile number on your account.',
                'phone.max' => 'Enter a 10-digit mobile number starting with 6, 7, 8 or 9.',
            ],
            ['phone'],
        );

        $this->ensureCanRequestPhoneCode();
        $this->countPhoneCodeRequest();

        $request->handle($this->phone, request()->ip());

        $this->step = 'code';
        $this->reset('code');
        $this->resetValidation();

        session()->now(
            'success',
            'If that number has a '.BusinessName::current().' account, a sign-in code is on its way on WhatsApp. '
                .'If WhatsApp is not working, it goes to the email address on the account.',
        );
    }

    public function changePhone(): void
    {
        $this->step = 'phone';
        $this->reset('code');
        $this->resetValidation();
    }

    public function verify(VerifyPhoneOtpAction $verify): mixed
    {
        $this->validateAndFocus(
            ['code' => ['required', 'digits:6']],
            [
                'code.required' => 'Enter the six-digit code we sent you.',
                'code.digits' => 'The code is six digits.',
            ],
            ['code'],
        );

        $this->ensureCanEnterPhoneCode();
        $this->countPhoneCodeEntry();

        try {
            $user = $verify->handle($this->phone, $this->code);
        } catch (OtpRejectedException $e) {
            $this->addError($e->field, $e->getMessage());
            $this->dispatch('crud-focus-invalid', field: $e->field);

            return null;
        }

        $this->clearPhoneOtpThrottles();

        // No "remember me": a one-off code must not become a long session.
        Auth::login($user);
        session()->regenerate();

        return $this->redirect(app(ContinueAfterSignIn::class)->url($user));
    }

    public function maskedPhone(): string
    {
        return WhatsAppNumber::masked($this->phone);
    }
}
