<?php

declare(strict_types=1);

namespace App\Livewire\Concerns;

use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * A refused save empties the password boxes, so that a password never travels
 * back with the response. When one had been typed, this says so under the new
 * password box; otherwise the next save would quietly skip the password change.
 */
trait ExplainsClearedPasswords
{
    protected function explainClearedPasswords(Throwable $e, string $field, mixed $typed): void
    {
        if (! $e instanceof ValidationException) {
            return;
        }

        $errors = $e->validator->errors();

        if (filled($typed) && ! $errors->has($field)) {
            $errors->add($field, 'The password boxes were cleared for safety. Please type your passwords again.');
        }
    }
}
