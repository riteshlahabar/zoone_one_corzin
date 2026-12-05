<?php

declare(strict_types=1);

namespace Modules\Customer\Shell\Concerns;

use Illuminate\Validation\ValidationException;

/**
 * The CLAUDE.md rule "scroll to and highlight the first invalid field" for the
 * shell's own one input, the header location picker.
 *
 * chrome.js already owns the scroll, the `.is-invalid` class and the focus; all
 * this does is name the field it should act on.
 *
 * A copy per sub-module rather than one shared trait, exactly as Account,
 * Catalog, Checkout and Store each keep their own: no sub-module may reach
 * into another's namespace, and the shell least of all — every screen renders
 * inside it, so a dependency pointing outwards from here would make the shell
 * depend on a page.
 *
 * The error bag is filled here on purpose: Livewire populates it from its own
 * `exception()` hook, which runs only after the calling method has unwound, so
 * a dispatch sent before the re-throw would otherwise travel with an empty bag.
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
