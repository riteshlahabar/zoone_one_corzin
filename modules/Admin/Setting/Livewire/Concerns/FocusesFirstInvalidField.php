<?php

declare(strict_types=1);

namespace Modules\Admin\Setting\Livewire\Concerns;

use Illuminate\Validation\ValidationException;

/**
 * The CLAUDE.md rule "scroll to and highlight the first invalid field" for the
 * mail settings screen, which is a single hand-built form rather than a CRUD
 * kit resource form.
 *
 * `zooneone-crud.js` already owns the scroll, the highlight class and the
 * focus; all this does is name the field it should act on. The order is passed
 * in rather than read from the error bag, because the first field the
 * validator reports is not necessarily the first one on screen.
 *
 * The error bag is filled here on purpose: Livewire populates it from its own
 * `exception()` hook, which runs only after the calling method has unwound, so
 * reading it before the re-throw would read an empty bag — the same reason as
 * App\Livewire\Crud\ResourceForm::submit(). Each sub-module keeps its own copy
 * of this trait, which is the shape already established across the seven
 * copies in modules/Customer.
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
