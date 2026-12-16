<?php

declare(strict_types=1);

namespace App\Livewire\Concerns;

use App\Exceptions\PictureRefusedException;
use App\Support\FileSize;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Features\SupportFileUploads\WithFileUploads;
use Throwable;

/**
 * Livewire uploads that never fail silently. Use it in place of
 * WithFileUploads on every screen with a file field.
 *
 * A file refused before it reaches the component (over Livewire's 12 MB
 * temporary limit, over PHP's own limits, a dropped connection) leaves the
 * property unchanged, so an optional field would still save without its file.
 * This remembers the failure, shows the field's own limit, and fails
 * validate() until another file is uploaded or the failed one is cleared.
 *
 * A picture the Action refuses while saving (damaged, too many pixels) shows
 * its message under its own field, in the same way.
 */
trait WithGuardedUploads
{
    use WithFileUploads {
        _finishUpload as private livewireFinishUpload;
        _uploadErrored as private livewireUploadErrored;
    }

    /** @var array<string, string> upload property => message */
    #[Locked]
    public array $failedUploads = [];

    /** @return array<string, int> upload property, or a pattern such as `photos.*` => limit in KB */
    abstract protected function uploadLimits(): array;

    public function _finishUpload($name, $tmpPath, $isMultiple, $append = true): void
    {
        $this->forgetFailedUpload($name);
        $this->livewireFinishUpload($name, $tmpPath, $isMultiple, $append);
    }

    public function _uploadErrored($name, $errorsInJson, $isMultiple): void
    {
        $limit = $this->uploadLimitFor((string) $name);

        if ($limit === null) {
            $this->livewireUploadErrored($name, $errorsInJson, $isMultiple);

            return;
        }

        $this->dispatch('upload:errored', name: $name)->self();
        $this->failUpload($name, 'The file did not upload. It must be '.$this->uploadLimitText($limit).'. Choose another file, or remove this one.');

        throw ValidationException::withMessages([$this->uploadErrorKey($name) => $this->failedUploads[$name]]);
    }

    /** "Remove this file": forget the failed or refused file and carry on without one. */
    public function clearFailedUpload(string $name): void
    {
        if ($this->uploadLimitFor($name) === null) {
            return;
        }

        $this->forgetFailedUpload($name);

        if (data_get($this, $name) instanceof UploadedFile) {
            data_set($this, $name, null);
        }
    }

    /**
     * Every validate() call goes through the guard. Registered as a callback
     * because overriding validate() here would let the browser call it.
     */
    public function bootWithGuardedUploads(): void
    {
        $this->withValidator(fn (Validator $validator) => $this->guardUploads($validator));
    }

    /** Livewire calls this for anything thrown while the screen handles a request. */
    public function exceptionWithGuardedUploads(Throwable $e, callable $stopPropagation): void
    {
        if (! $e instanceof PictureRefusedException) {
            return;
        }

        $key = $this->fieldHolding($e->upload);
        $this->addError($key, $e->getMessage());
        $this->dispatch('crud-focus-invalid', field: str_replace('form.', '', $key));
        $stopPropagation();
    }

    /** Error bag key of the field this upload was chosen in. */
    protected function fieldHolding(?UploadedFile $file): string
    {
        $names = array_keys($this->uploadLimits());

        foreach ($names as $name) {
            if ($file !== null && data_get($this, $name) === $file) {
                return $name;
            }
        }

        return $names[0];
    }

    /** For a screen that builds its own validator instead of calling validate(). */
    protected function guardUploads(Validator $validator): Validator
    {
        $validator->after(function (Validator $validator): void {
            // Livewire drops the callback after one use.
            $this->bootWithGuardedUploads();

            foreach ($this->failedUploads as $name => $message) {
                $key = $this->uploadErrorKey($name);
                // Says why there is no file, rather than "choose a file".
                $validator->errors()->forget($key);
                $validator->errors()->add($key, $message);
            }
        });

        return $validator;
    }

    protected function failUpload(string $name, string $message): void
    {
        $this->failedUploads[$name] = $message;
    }

    protected function forgetFailedUpload(string $name): void
    {
        unset($this->failedUploads[$name]);
        $this->resetValidation($this->uploadErrorKey($name));
    }

    /** Reads after "It must be". A field with a limit for each type says both. */
    protected function uploadLimitText(int $kilobytes): string
    {
        return FileSize::label($kilobytes).' or smaller';
    }

    /** The error bag key the screen shows this upload's message under. */
    protected function uploadErrorKey(string $name): string
    {
        return $name;
    }

    private function uploadLimitFor(string $name): ?int
    {
        foreach ($this->uploadLimits() as $pattern => $kilobytes) {
            if (Str::is($pattern, $name)) {
                return $kilobytes;
            }
        }

        return null;
    }
}
