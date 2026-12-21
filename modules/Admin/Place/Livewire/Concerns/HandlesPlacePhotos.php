<?php

declare(strict_types=1);

namespace Modules\Admin\Place\Livewire\Concerns;

use App\Actions\Place\SavePlaceAction;
use App\Livewire\Concerns\WithGuardedUploads;
use App\Models\Place;
use App\Pictures\PictureStore;
use App\Support\PlacePhotoUrl;
use Illuminate\Http\UploadedFile;
use Livewire\Attributes\Locked;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Modules\Admin\Place\Livewire\PlaceRules;

/**
 * The photos of the place form: one main photo (crud.image-field) and up to
 * SavePlaceAction::MAX_PHOTOS more. Nothing is stored or deleted until the
 * form is saved. Saved photos are named by their row id, never by a path.
 */
trait HandlesPlacePhotos
{
    use WithGuardedUploads;

    #[Locked]
    public ?string $mainPhotoUrl = null;

    /** @var array<int, string> saved photo id => URL */
    #[Locked]
    public array $savedPhotos = [];

    /** @var list<int> saved photos to delete on save */
    #[Locked]
    public array $removedPhotos = [];

    /** @var array<string, mixed> token => temporary upload */
    public array $newPhotos = [];

    /** @var array<int, mixed> the file input; emptied into newPhotos */
    public array $incomingPhotos = [];

    #[Locked]
    public int $photoCounter = 0;

    private function loadPhotos(Place $place): void
    {
        $this->mainPhotoUrl = PlacePhotoUrl::for($place->image_path);
        $this->savedPhotos = $place->photos->mapWithKeys(fn ($photo): array => [(int) $photo->id => PlacePhotoUrl::orPlaceholder($photo->path)])->all();
    }

    /** Each file is checked on its own, so one bad file names itself. */
    public function updatedIncomingPhotos(): void
    {
        $files = $this->incomingPhotos;
        $this->incomingPhotos = [];
        $this->resetValidation('incomingPhotos');
        $problems = [];

        foreach ($files as $file) {
            $name = $file instanceof UploadedFile ? '"'.$file->getClientOriginalName().'"' : 'That file';

            if ($this->photoCount() >= SavePlaceAction::MAX_PHOTOS) {
                $problems[] = "{$name} was not added: a place can have at most ".SavePlaceAction::MAX_PHOTOS.' more photos.';

                continue;
            }

            $check = validator(['photo' => $file], ['photo' => ['required', ...PlaceRules::photo()]], PlaceRules::photoMessages('photo', $name));

            if ($check->fails()) {
                $problems[] = $check->errors()->first('photo');

                continue;
            }

            $this->newPhotos['n'.(++$this->photoCounter)] = $file;
        }

        foreach ($problems as $problem) {
            $this->addError('incomingPhotos', $problem);
        }

        if ($problems !== []) {
            $this->dispatch('crud-focus-invalid', field: 'incomingPhotos');
        }
    }

    public function removeSavedPhoto(int $id): void
    {
        if (isset($this->savedPhotos[$id])) {
            unset($this->savedPhotos[$id]);
            $this->removedPhotos[] = $id;
        }
    }

    public function removeNewPhoto(string $token): void
    {
        unset($this->newPhotos[$token]);
        $this->resetValidation('newPhotos.'.$token);
    }

    public function photoCount(): int
    {
        return count($this->savedPhotos) + count($this->newPhotos);
    }

    /** @return list<array{key: string, url: ?string, name: string, remove: string}> for the view */
    public function photoTiles(): array
    {
        $tiles = [];

        foreach ($this->savedPhotos as $id => $url) {
            $tiles[] = ['key' => 's'.$id, 'url' => $url, 'name' => 'Saved photo', 'remove' => 'removeSavedPhoto('.(int) $id.')'];
        }

        foreach ($this->newUploads() as $token => $file) {
            $tiles[] = [
                'key' => $token,
                'url' => $file instanceof TemporaryUploadedFile && $file->isPreviewable() ? $file->temporaryUrl() : null,
                'name' => $file->getClientOriginalName(),
                'remove' => 'removeNewPhoto('.json_encode($token, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG).')',
            ];
        }

        return $tiles;
    }

    /** @return array{model: string, saved: ?string, removeFlag: ?string, shape: string} crud.image-field state; the main photo is only ever replaced */
    public function imageFieldState(string $key): array
    {
        return ['model' => 'form.image', 'saved' => $this->mainPhotoUrl, 'removeFlag' => null, 'shape' => 'width:160px;height:110px'];
    }

    /** @return array<string, UploadedFile> */
    private function newUploads(): array
    {
        return array_filter($this->newPhotos, fn (mixed $file): bool => $file instanceof UploadedFile);
    }

    protected function uploadLimits(): array
    {
        return ['form.image' => PictureStore::MAX_KILOBYTES, 'incomingPhotos' => PictureStore::MAX_KILOBYTES];
    }

    /** A photo refused while saving shows its message under its own field. */
    protected function fieldHolding(?UploadedFile $file): string
    {
        return in_array($file, $this->newPhotos, true) ? 'incomingPhotos' : 'form.image';
    }

    /** @return array<string, mixed> */
    private function photoRules(): array
    {
        return [
            'form.image' => [$this->mainPhotoUrl === null ? 'required' : 'nullable', ...PlaceRules::photo()],
            'newPhotos' => ['array', 'max:'.SavePlaceAction::MAX_PHOTOS],
            'newPhotos.*' => PlaceRules::photo(),
        ];
    }

    /** @return array<string, string> */
    private function photoRuleMessages(): array
    {
        return [
            'form.image.required' => 'Choose the main photo.',
            ...PlaceRules::photoMessages('form.image', 'The main photo'),
            'newPhotos.max' => 'A place can have at most '.SavePlaceAction::MAX_PHOTOS.' more photos.',
            ...PlaceRules::photoMessages('newPhotos.*', 'A photo'),
        ];
    }
}
