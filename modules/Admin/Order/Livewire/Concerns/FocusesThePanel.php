<?php

declare(strict_types=1);

namespace Modules\Admin\Order\Livewire\Concerns;

use Illuminate\Validation\ValidationException;

/**
 * The CLAUDE.md rule "scroll to and highlight the first invalid field" for the
 * three action panels on the order detail screen, which are hand-built rather
 * than CRUD kit forms — a panel is two fields and a confirmation, not a
 * resource form, so it declares no FormConfig for ResourceForm to walk.
 *
 * zooneone-crud.js already owns the scroll, the highlight and the focus; all
 * this does is name the field it should act on, and name them in on-screen
 * order rather than in whatever order the validator reported.
 *
 * The error bag is filled here on purpose: Livewire populates it from its own
 * exception() hook, which runs only after the calling method has unwound, so
 * reading it before the re-throw would read an empty bag. Same reason as
 * App\Livewire\Crud\ResourceForm::submit().
 */
trait FocusesThePanel
{
    /**
     * @param  array<string, list<string>>  $rules
     * @param  array<string, string>  $messages
     * @param  list<string>  $fieldOrder  the panel's fields, top to bottom
     *
     * @throws ValidationException
     */
    protected function validatePanel(array $rules, array $messages, array $fieldOrder): void
    {
        try {
            $this->validate($rules, $messages);
        } catch (ValidationException $e) {
            $this->setErrorBag($e->validator->errors());

            foreach ($fieldOrder as $field) {
                if ($e->validator->errors()->has($field)) {
                    $this->dispatch('crud-focus-invalid', field: $field);

                    break;
                }
            }

            throw $e;
        }
    }
}
