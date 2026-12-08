<?php

declare(strict_types=1);

namespace Modules\Customer\Service\Livewire\Concerns;

use App\Exceptions\BookingBlockedException;
use Illuminate\Validation\ValidationException;

/**
 * The CLAUDE.md "highlight the first invalid field" rule for the booking
 * screens. chrome.js owns the scroll and focus; this names the field, both
 * for a failed validation and for a refusal from the booking domain.
 */
trait ReportsBookingErrors
{
    /** @return array<string, mixed> */
    protected function validateFieldAndFocus(string $field): array
    {
        try {
            return $this->validateOnly($field);
        } catch (ValidationException $e) {
            $this->setErrorBag($e->validator->errors());
            $this->dispatch('crud-focus-invalid', field: $field);

            throw $e;
        }
    }

    /** @return array<string, mixed> */
    protected function validateAndFocus(): array
    {
        try {
            return $this->validate();
        } catch (ValidationException $e) {
            $this->setErrorBag($e->validator->errors());
            $this->dispatch('crud-focus-invalid', field: (string) array_key_first($e->errors()));

            throw $e;
        }
    }

    protected function showBlocked(BookingBlockedException $e): void
    {
        $this->addError($e->field, $e->getMessage());
        $this->dispatch('crud-focus-invalid', field: $e->field);
    }
}
