<?php

declare(strict_types=1);

namespace Modules\Seller\TableBooking\Livewire\Concerns;

use App\Exceptions\TableBookingRefusedException;
use Illuminate\Validation\ValidationException;

/** Shows every message at its field and moves to the first one. */
trait ValidatesAndFocuses
{
    /**
     * @param  array<string, mixed>  $rules
     * @param  array<string, string>  $messages
     */
    private function validateAndFocus(array $rules, array $messages): void
    {
        $this->resetValidation();
        $validator = validator($this->only(array_keys($rules)), $rules, $messages);

        if ($validator->fails()) {
            $this->setErrorBag($validator->errors());
            $this->dispatch('crud-focus-invalid', field: (string) array_key_first($validator->errors()->messages()));

            throw new ValidationException($validator);
        }
    }

    /** A refusal of the domain, under the field it names (prefixed, such as "form."). */
    private function showRefusal(TableBookingRefusedException $e, string $prefix = ''): void
    {
        $this->addError($prefix.$e->field, $e->getMessage());
        $this->dispatch('crud-focus-invalid', field: $prefix.$e->field);
    }
}
