<?php

declare(strict_types=1);

namespace App\Livewire\Crud;

use App\Livewire\Crud\Config\FormConfig;
use App\Support\FieldLabel;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

/**
 * Every create/edit screen in both panels extends this. It owns the red
 * asterisk, per-field messages and focusing the first invalid field, so no
 * screen reimplements the validation rules in docs/rules/validation.md.
 *
 * A screen supplies formConfig(), rules(), validationMessages() and persist().
 */
abstract class ResourceForm extends Component
{
    /** @var array<string, mixed> */
    public array $form = [];

    abstract protected function formConfig(): FormConfig;

    /** @return array<string, mixed> Keyed by form.<field>, as Livewire expects. */
    abstract protected function rules(): array;

    /** Writes the record. Returns where to go next, or null to stay. */
    abstract protected function persist(): ?string;

    public function render(): View
    {
        return view('crud.form-page', [
            'config' => $this->formConfig(),
        ]);
    }

    /**
     * Field-specific messages. A screen overrides this; the generic
     * "please fill all fields" message is never acceptable.
     *
     * @return array<string, string>
     */
    protected function validationMessages(): array
    {
        return [];
    }

    /** @return array<string, string> */
    protected function validationAttributes(): array
    {
        $attributes = [];

        foreach ($this->formConfig()->allFields() as $field) {
            $attributes["form.{$field->key}"] = FieldLabel::midSentence($field->label);
        }

        return $attributes;
    }

    public function submit(): mixed
    {
        try {
            $this->validate(
                $this->rules(),
                $this->validationMessages(),
                $this->validationAttributes(),
            );
        } catch (ValidationException $e) {
            // Livewire fills the error bag from its own exception() hook, which runs
            // only after this method has unwound. Fill it here or focusFirstInvalid()
            // reads an empty bag and the scroll-to-first-invalid rule does nothing.
            $this->setErrorBag($e->validator->errors());
            $this->focusFirstInvalid();

            throw $e;
        }

        $redirect = $this->saveRecord();

        if ($redirect !== null) {
            return $this->redirect($redirect, navigate: true);
        }

        return null;
    }

    /** Runs persist(). SavesPicturesWithRecord makes it all or nothing. */
    protected function saveRecord(): ?string
    {
        return $this->persist();
    }

    /**
     * Tells the browser which field to scroll to and highlight — the first one
     * in on-screen order, not the first one the validator happened to report.
     */
    protected function focusFirstInvalid(): void
    {
        $failed = array_keys($this->getErrorBag()->messages());

        foreach ($this->formConfig()->allFields() as $field) {
            // A file field binds to its own property, so its key has no `form.`.
            if (in_array("form.{$field->key}", $failed, true) || in_array($field->key, $failed, true)) {
                $this->dispatch('crud-focus-invalid', field: $field->key);

                return;
            }

            $nested = Arr::first($failed, fn (string $key): bool => Str::startsWith($key, $field->errorPrefixes));

            if ($nested !== null) {
                $this->dispatch('crud-focus-invalid', field: $nested);

                return;
            }
        }

        // A rule that is not tied to a declared field still needs a target.
        if ($failed !== []) {
            $this->dispatch('crud-focus-invalid', field: str_replace('form.', '', $failed[0]));
        }
    }

    /** Fills the form from an existing record, for an edit screen. */
    protected function fillForm(array $values): void
    {
        foreach ($this->formConfig()->allFields() as $field) {
            $this->form[$field->key] = $values[$field->key] ?? ($this->form[$field->key] ?? null);
        }
    }

    /** Blank values for every declared field, so no key is ever undefined. */
    protected function blankForm(): array
    {
        $blank = [];

        foreach ($this->formConfig()->allFields() as $field) {
            $blank[$field->key] = match ($field->type->value) {
                'checkbox' => false,
                'multi-select' => [],
                default => '',
            };
        }

        return $blank;
    }
}
