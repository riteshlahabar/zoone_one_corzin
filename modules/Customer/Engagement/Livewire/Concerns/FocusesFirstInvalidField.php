<?php

declare(strict_types=1);

namespace Modules\Customer\Engagement\Livewire\Concerns;

use Illuminate\Validation\ValidationException;

/**
 * The CLAUDE.md rule "scroll to and highlight the first invalid field" for the
 * engagement screens' hand-built forms. A copy per sub-module, as Account,
 * Catalog, Checkout and Store each keep their own, so no sub-module reaches
 * into another's namespace.
 *
 * chrome.js already owns the scroll, the `.is-invalid` class and the focus; all
 * this does is name the field it should act on. The order is passed in rather
 * than read from the error bag, because the first field the validator reports
 * is not necessarily the first one on screen.
 *
 * The error bag is filled here on purpose: Livewire populates it from its own
 * `exception()` hook, which runs only after the calling method has unwound, so
 * reading it before the re-throw would read an empty bag. Same reason as
 * App\Livewire\Crud\ResourceForm::submit().
 */
trait FocusesFirstInvalidField
{
    /**
     * @param  array<string, mixed>  $rules
     * @param  array<string, string>  $messages
     * @param  list<string>  $order  field names in on-screen order
     * @return array<string, mixed>
     */
    protected function validateAndFocus(array $rules, array $messages, array $order): array
    {
        try {
            return $this->validate($rules, $messages);
        } catch (ValidationException $e) {
            $this->setErrorBag($e->validator->errors());
            $this->focusFirstInvalid($order);

            throw $e;
        }
    }

    /** @param  list<string>  $order */
    protected function focusFirstInvalid(array $order): void
    {
        foreach ($order as $field) {
            if ($this->getErrorBag()->has($field)) {
                $this->dispatch('crud-focus-invalid', field: $field);

                return;
            }
        }
    }
}
