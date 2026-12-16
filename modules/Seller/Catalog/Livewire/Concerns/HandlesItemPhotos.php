<?php

declare(strict_types=1);

namespace Modules\Seller\Catalog\Livewire\Concerns;

use App\Actions\Catalog\Data\ItemPhotoReplacement;
use App\Actions\Catalog\SaveItemPhotosAction;
use App\Livewire\Concerns\SavesPicturesWithRecord;
use App\Livewire\Concerns\WithGuardedUploads;
use App\Models\Item;
use App\Pictures\PicturePurpose;
use App\Pictures\PictureStore;
use App\Rules\ProcessablePicture;
use App\Support\ItemPhotoUrl;
use Illuminate\Http\UploadedFile;
use Livewire\Attributes\Locked;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

/**
 * The Photos section of the seller item form: pick several files, see
 * thumbnails, reorder and choose the cover (always the first). Each tile can
 * be replaced (the file swaps in place) or removed (rule 5); an old or
 * removed file is deleted on save.
 * Nothing is stored until the form is saved; SaveItemPhotosAction then
 * writes files and rows.
 *
 * Photos are referred to by token only. Existing paths sit in a #[Locked]
 * map the browser cannot change, and the Action re-checks them against the
 * item's own rows anyway.
 */
trait HandlesItemPhotos
{
    use SavesPicturesWithRecord, WithGuardedUploads;

    private const PHOTO_MIMES = 'jpg,jpeg,png,webp';

    private const PHOTO_MAX_KB = PictureStore::MAX_KILOBYTES;

    /** @var array<string, string> token => stored path */
    #[Locked]
    public array $storedPhotos = [];

    /** @var array<string, mixed> token => temporary upload; on a stored token, its replacement */
    public array $newPhotos = [];

    /** @var array<string, mixed> each tile's Replace input; a valid file moves to newPhotos */
    public array $replacementPhotos = [];

    /** @var list<string> tokens in display order; the first is the cover */
    public array $photoOrder = [];

    /** @var array<int, mixed> the file input; emptied into */
    public array $incomingPhotos = [];

    #[Locked]
    public int $photoCounter = 0;

    private function loadPhotos(Item $item): void
    {
        $paths = collect([$item->image_path])->merge($item->images->pluck('path'))
            ->filter(fn ($path): bool => is_string($path) && $path !== '')->unique()->values();

        foreach ($paths as $index => $path) {
            $this->storedPhotos['s'.$index] = $path;
            $this->photoOrder[] = 's'.$index;
        }
    }

    /** Each chosen file is checked on its own, so one bad file names itself. */
    public function updatedIncomingPhotos(): void
    {
        $this->resetValidation('incomingPhotos');
        $problems = [];
        $refused = [];

        foreach ($this->incomingPhotos as $file) {
            $name = $file instanceof UploadedFile ? $file->getClientOriginalName() : 'That file';

            if (count($this->photoOrder) >= SaveItemPhotosAction::MAX) {
                $problems[] = "\"{$name}\" was not added: an item can have at most ".SaveItemPhotosAction::MAX.' photos.';

                continue;
            }

            $check = validator(['photo' => $file], ['photo' => $this->photoFileRule()], $this->photoFileMessages($name));

            if ($check->fails()) {
                $problems[] = $refused[] = $check->errors()->first('photo');

                continue;
            }

            $token = 'n'.(++$this->photoCounter);
            $this->newPhotos[$token] = $file;
            $this->photoOrder[] = $token;
        }

        $this->incomingPhotos = [];

        foreach ($problems as $problem) {
            $this->addError('incomingPhotos', $problem);
        }

        // A refused file holds the save back until it is replaced or removed.
        if ($refused !== []) {
            $this->failUpload('incomingPhotos', implode(' ', $refused));
        }

        if ($problems !== []) {
            $this->dispatch('crud-focus-invalid', field: 'incomingPhotos');
        }
    }

    /**
     * A tile's Replace input: the new file takes the tile's place (and its
     * cover spot). On a saved photo the old file is deleted when the form is
     * saved.
     */
    public function updatedReplacementPhotos(mixed $file, ?string $token = null): void
    {
        if ($token === null) {
            $this->replacementPhotos = [];

            return;
        }

        unset($this->replacementPhotos[$token]);
        $this->resetValidation('newPhotos.'.$token);

        if (! in_array($token, $this->photoOrder, true)) {
            return;
        }

        $name = $file instanceof UploadedFile ? $file->getClientOriginalName() : 'That file';
        $check = validator(['photo' => $file], ['photo' => $this->photoFileRule()], $this->photoFileMessages($name));

        if ($check->fails()) {
            $this->failUpload('replacementPhotos.'.$token, $check->errors()->first('photo'));
            $this->addError('newPhotos.'.$token, $check->errors()->first('photo'));
            $this->dispatch('crud-focus-invalid', field: 'newPhotos.'.$token);

            return;
        }

        $this->newPhotos[$token] = $file;
    }

    /** Take a tile away; a saved photo's file is deleted when the form is saved. */
    public function removePhoto(string $token): void
    {
        $this->photoOrder = array_values(array_diff($this->photoOrder, [$token]));
        unset($this->newPhotos[$token]);
        $this->forgetFailedUpload('replacementPhotos.'.$token);
    }

    public function movePhoto(string $token, int $by): void
    {
        $from = array_search($token, $this->photoOrder, true);
        $to = is_int($from) ? $from + ($by < 0 ? -1 : 1) : -1;

        if ($to < 0 || $to >= count($this->photoOrder)) {
            return;
        }

        [$this->photoOrder[$from], $this->photoOrder[$to]] = [$this->photoOrder[$to], $this->photoOrder[$from]];
    }

    /** Drag-and-drop sends the whole order; only known tokens are kept. */
    public function reorderPhotos(array $tokens): void
    {
        $known = array_values(array_intersect(array_map('strval', $tokens), $this->photoOrder));
        $this->photoOrder = array_values(array_unique([...$known, ...$this->photoOrder]));
    }

    public function makeCover(string $token): void
    {
        if (in_array($token, $this->photoOrder, true)) {
            $this->photoOrder = [$token, ...array_values(array_diff($this->photoOrder, [$token]))];
        }
    }

    /** @return list<array{token: string, url: ?string, name: string}> for the view */
    public function photoTiles(): array
    {
        $tiles = [];

        foreach ($this->photoOrder as $token) {
            if (($this->newPhotos[$token] ?? null) instanceof UploadedFile) {
                $file = $this->newPhotos[$token];
                $tiles[] = ['token' => $token, 'url' => $file instanceof TemporaryUploadedFile && $file->isPreviewable() ? $file->temporaryUrl() : null,
                    'name' => $file->getClientOriginalName()];
            } elseif (isset($this->storedPhotos[$token])) {
                $tiles[] = ['token' => $token, 'url' => ItemPhotoUrl::for($this->storedPhotos[$token]), 'name' => 'Saved photo'];
            }
        }

        return $tiles;
    }

    protected function uploadLimits(): array
    {
        return ['incomingPhotos' => self::PHOTO_MAX_KB, 'replacementPhotos.*' => self::PHOTO_MAX_KB];
    }

    /** A tile's Replace input shows its message on the tile. */
    protected function uploadErrorKey(string $name): string
    {
        return str_replace('replacementPhotos.', 'newPhotos.', $name);
    }

    /** A photo refused while saving shows its message on its own tile. */
    protected function fieldHolding(?UploadedFile $file): string
    {
        $token = array_search($file, $this->newPhotos, true);

        return $token === false ? 'incomingPhotos' : 'newPhotos.'.$token;
    }

    /** @return array<string, mixed> */
    private function photoRules(): array
    {
        return [
            'photoOrder' => ['array', 'max:'.SaveItemPhotosAction::MAX],
            'newPhotos.*' => $this->photoFileRule(),
        ];
    }

    /** @return array<string, string> */
    private function photoMessages(): array
    {
        return [
            'photoOrder.max' => 'An item can have at most '.SaveItemPhotosAction::MAX.' photos.',
            ...collect($this->photoFileMessages('This photo'))
                ->mapWithKeys(fn (string $text, string $key) => [str_replace('photo.', 'newPhotos.*.', $key) => $text])
                ->all(),
        ];
    }

    /** @return list<mixed> */
    private function photoFileRule(): array
    {
        return ['file', 'mimes:'.self::PHOTO_MIMES, 'mimetypes:image/jpeg,image/png,image/webp', 'max:'.self::PHOTO_MAX_KB, new ProcessablePicture(PicturePurpose::ItemPhoto)];
    }

    /** @return array<string, string> */
    private function photoFileMessages(string $name): array
    {
        $type = "\"{$name}\" must be a JPG, PNG or WEBP image.";

        return [
            'photo.file' => "\"{$name}\" did not upload. Try choosing it again.",
            'photo.mimes' => $type,
            'photo.mimetypes' => $type,
            'photo.max' => "\"{$name}\" is larger than 10 MB. Choose a smaller photo.",
        ];
    }

    /** Called after the item is saved: cover first, then the rest. */
    private function persistPhotos(Item $item): void
    {
        $ordered = [];

        foreach ($this->photoOrder as $token) {
            $stored = $this->storedPhotos[$token] ?? null;
            $upload = $this->newPhotos[$token] ?? null;

            if ($upload instanceof UploadedFile) {
                $ordered[] = $stored === null ? $upload : new ItemPhotoReplacement($stored, $upload);
            } elseif ($stored !== null) {
                $ordered[] = $stored;
            }
        }

        app(SaveItemPhotosAction::class)->handle($item, $ordered);
    }
}
