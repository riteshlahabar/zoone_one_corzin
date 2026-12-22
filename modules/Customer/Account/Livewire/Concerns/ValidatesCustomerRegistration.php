<?php

declare(strict_types=1);

namespace Modules\Customer\Account\Livewire\Concerns;

use App\Enums\UserRole;
use Illuminate\Validation\Rule;

/**
 * The Create account rules and their per-field messages. Run before a code is
 * sent and again before the account is made, so a number or email taken in
 * between is refused. Needs FocusesFirstInvalidField on the component.
 */
trait ValidatesCustomerRegistration
{
    protected function validateRegistration(): void
    {
        $this->phone = trim($this->phone);
        $this->validateAndFocus(
            $this->registerRules(),
            $this->registerMessages(),
            ['phone', 'name', 'email', 'password', 'passwordConfirmation'],
        );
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
