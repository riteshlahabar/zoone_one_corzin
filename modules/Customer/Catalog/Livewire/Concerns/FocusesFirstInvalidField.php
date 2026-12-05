<?php

declare(strict_types=1);

namespace Modules\Customer\Catalog\Livewire\Concerns;

use Illuminate\Validation\ValidationException;

/**
 * The CLAUDE.md rule "scroll to and highlight the first invalid field" for the
 * catalog screens, which are hand-built forms rather than CRUD kit forms.
 *
 * chrome.js already owns the scroll, the `.is-invalid` class and the focus; all
 * this does is name the field it should act on.
 *
 * The error bag is filled here on purpose: Livewire populates it from its own
 * `exception()` hook, which runs only after the calling method has unwound, so
 * reading it before the re-throw would read an empty bag. Same reason as
 * App\Livewire\Crud\ResourceForm::submit().
 */
trait FocusesFirstInvalidField
{
    /**
     * Validates one field and, when it fails, tells chrome.js which field to
     * scroll to before letting the exception through.
     *
     * @return array<string, mixed>
     */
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
}
