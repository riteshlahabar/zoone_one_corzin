<?php

declare(strict_types=1);

namespace Modules\Seller\Auth\Livewire\Concerns;

use App\Enums\UserRole;
use App\Support\IndianStates;
use App\Support\Pincode;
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
        'ownerName', 'phone', 'email', 'superCategoryId', 'storeName',
        'addressLine', 'addressLine2', 'landmark', 'city', 'state', 'pincode', 'categoryId', 'password', 'acceptTerms', 'otp',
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
            // Required: it is the store's public contact number, a login id,
            // and sellers.phone is NOT NULL. Unique among seller accounts so a
            // mobile sign-in resolves to exactly one store owner.
            'phone' => ['required', 'string', 'regex:/^[6-9][0-9]{9}$/',
                Rule::unique('users', 'phone')->where('role', UserRole::Seller->value)],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')],
            'superCategoryId' => ['required', 'integer',
                Rule::exists('super_categories', 'id')->whereNotNull('type')->where('is_active', true)],
            'storeName' => ['required', 'string', 'max:150'],
            'addressLine' => ['required', 'string', 'max:255'],
            'addressLine2' => ['nullable', 'string', 'max:255'],
            'landmark' => ['nullable', 'string', 'max:150'],
            'city' => ['required', 'string', 'max:80'],
            'state' => ['required', 'string', Rule::in(IndianStates::ALL)],
            'pincode' => ['required', 'string', Pincode::RULE, Rule::exists('pincodes', 'pincode')],
            'categoryId' => [
                $this->categories()->isNotEmpty() ? 'required' : 'nullable', 'integer',
                Rule::in($this->categories()->keys()->all()),
            ],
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
            'superCategoryId.required' => 'Choose what you want to list: Products, Services or Both.',
            'superCategoryId.integer' => 'Choose what you want to list: Products, Services or Both.',
            'superCategoryId.exists' => 'Choose Products, Services or Both.',
            'storeName.required' => 'Enter your business or brand name.',
            'storeName.max' => 'A business name cannot exceed 150 characters.',
            'addressLine.required' => 'Enter address line 1: shop number, building and street.',
            'addressLine.max' => 'An address cannot exceed 255 characters.',
            'pincode.required' => 'Enter the 6-digit pincode of the business.',
            'addressLine2.max' => 'Address line 2 cannot exceed 255 characters.',
            'landmark.max' => 'A landmark cannot exceed 150 characters.',
            'city.required' => 'Enter the city or district of the business.',
            'city.max' => 'A city name cannot exceed 80 characters.',
            'state.required' => 'Choose the state or union territory.',
            'state.in' => 'Choose a state or union territory from the list.',
            'pincode.regex' => Pincode::MESSAGE,
            'pincode.exists' => 'We do not recognise that pincode. Check the 6 digits and try again.',
            'categoryId.required' => 'Choose your business category.',
            'categoryId.integer' => 'Choose your business category from the list.',
            'categoryId.in' => 'Choose a business category from the list.',
            'password.required' => 'Create a password.',
            'password.min' => 'A password needs at least 8 characters.',
            'acceptTerms.accepted' => 'Agree to the Partner Terms and Privacy Policy to continue.',
            'otp.required' => 'Enter the verification code.',
        ];
    }
}
