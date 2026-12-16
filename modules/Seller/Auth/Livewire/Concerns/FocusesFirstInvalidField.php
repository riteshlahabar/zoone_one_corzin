<?php

declare(strict_types=1);

namespace Modules\Seller\Auth\Livewire\Concerns;

use Illuminate\Validation\ValidationException;

/**
 * Scroll to and highlight the first invalid field, for the vendor auth forms.
 * The using class supplies FIELD_ORDER and messages().
 */
trait FocusesFirstInvalidField
{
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
}
