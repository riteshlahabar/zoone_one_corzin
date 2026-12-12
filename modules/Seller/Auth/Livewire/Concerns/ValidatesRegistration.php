<?php

declare(strict_types=1);

namespace Modules\Seller\Auth\Livewire\Concerns;

use App\Enums\UserRole;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Field rules, per-field messages and the scroll-to-first-invalid dispatch
 * for the vendor registration form, kept apart from its flow.
 */
trait ValidatesRegistration
{
    /** On-screen order, for the scroll-to-first-invalid rule. */
    private const FIELD_ORDER = [
        'ownerName', 'phone', 'email', 'password', 'acceptTerms', 'otp',
    ];

    /**
     * Validate, then name the first invalid field in on-screen order — not the
     * first the validator happens to report, which is rule order.
     *
     * @param  array<string, mixed>  $rules
     */
    private function validateAndFocus(array $rules): void
    {
        try {
            $this->validate($rules, $this->messages());
        } catch (ValidationException $e) {
            $this->setErrorBag($e->validator->errors());

            foreach (self::FIELD_ORDER as $field) {
                if ($this->getErrorBag()->has($field)) {
                    $this->dispatch('crud-focus-invalid', field: $field);

                    break;
                }
            }

            throw $e;
        }
    }

    /** @return array<string, mixed> */
    private function rules(): array
    {
        return [
            'ownerName' => ['required', 'string', 'max:150'],
            // Required: a login id, and every new store's default contact
            // number. Unique among seller accounts so a mobile sign-in
            // resolves to exactly one seller.
            'phone' => ['required', 'string', 'regex:/^[6-9][0-9]{9}$/',
                Rule::unique('users', 'phone')->where('role', UserRole::Seller->value)],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')],
            'password' => ['required', 'string', 'min:8'],
            'acceptTerms' => ['accepted'],
        ];
    }

    /** @return array<string, string> */
    private function messages(): array
    {
        return [
            'ownerName.required' => 'Enter the owner or contact person\'s full name.',
            'ownerName.max' => 'The name cannot exceed 150 characters.',
            'phone.required' => 'Enter the mobile number for this business.',
            'phone.regex' => 'Enter a 10-digit mobile number starting with 6, 7, 8 or 9.',
            'phone.unique' => 'A vendor account already uses this mobile number. Sign in instead.',
            'email.required' => 'Enter the business email address.',
            'email.email' => 'That does not look like a valid email address.',
            'email.unique' => 'An account already uses that email address. Sign in instead.',
            'email.max' => 'An email address cannot exceed 150 characters.',
            'password.required' => 'Create a password.',
            'password.min' => 'A password needs at least 8 characters.',
            'acceptTerms.accepted' => 'Agree to the Partner Terms and Privacy Policy to continue.',
            'otp.required' => 'Enter the verification code.',
        ];
    }
}
