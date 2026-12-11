<?php

declare(strict_types=1);

namespace Modules\Seller\Catalog\Livewire\Concerns;

use App\Actions\Catalog\Data\ItemPhotoReplacement;
use App\Actions\Catalog\SaveItemPhotosAction;
use App\Models\Item;
use App\Support\ItemPhotoUrl;
use Illuminate\Http\UploadedFile;
use Livewire\Attributes\Locked;

/**
 * The Photos section of the seller item form: pick several files, see
 * thumbnails, reorder and choose the cover (always the first). A photo, once
 * added, is locked: there is no remove, only Replace on its tile, which swaps
 * the file in place (the old one is deleted on save).
 * Nothing is stored until the form is saved; SaveItemPhotosAction then
 * writes files and rows.
 *
 * Photos are referred to by token only. Existing paths sit in a #[Locked]
 * map the browser cannot change, and the Action re-checks them against the
 * item's own rows anyway.
 */
trait HandlesItemPhotos
{
    private const PHOTO_MIMES = 'jpg,jpeg,png,webp';

    private const PHOTO_MAX_KB = 2048;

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

        foreach ($this->incomingPhotos as $file) {
            $name = $file instanceof UploadedFile ? $file->getClientOriginalName() : 'That file';

            if (count($this->photoOrder) >= SaveItemPhotosAction::MAX) {
                $problems[] = "\"{$name}\" was not added: an item can have at most ".SaveItemPhotosAction::MAX.' photos.';

                continue;
            }

            $check = validator(['photo' => $file], ['photo' => $this->photoFileRule()], $this->photoFileMessages($name));

            if ($check->fails()) {
                $problems[] = $check->errors()->first('photo');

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

        if ($problems !== []) {
            $this->dispatch('crud-focus-invalid', field: 'incomingPhotos');
        }
    }

    /**
     * A tile's Replace input: the new file takes the tile's place (and its
     * cover spot). On a saved photo the old file is deleted when the form is
     * saved; nothing else can take a photo away.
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
            $this->addError('newPhotos.'.$token, $check->errors()->first('photo'));
            $this->dispatch('crud-focus-invalid', field: 'newPhotos.'.$token);

            return;
        }

        $this->newPhotos[$token] = $file;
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
                $tiles[] = ['token' => $token, 'url' => method_exists($file, 'temporaryUrl') ? $file->temporaryUrl() : null,
                    'name' => $file->getClientOriginalName()];
            } elseif (isset($this->storedPhotos[$token])) {
                $tiles[] = ['token' => $token, 'url' => ItemPhotoUrl::for($this->storedPhotos[$token]), 'name' => 'Saved photo'];
            }
        }

        return $tiles;
    }

    /** @return array<string, mixed> */
    private function photoRules(): array
    {
        return [
            'photoOrder' => ['array', 'max:'.SaveItemPhotosAction::MAX, function (string $attribute, mixed $value, \Closure $fail): void {
                // photoOrder is browser-editable; a saved photo can never drop out of it.
                if (array_diff(array_keys($this->storedPhotos), is_array($value) ? $value : []) !== []) {
                    $fail('A saved photo cannot be removed. Use Replace on it to change the picture.');
                }
            }],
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

    /** @return list<string> */
    private function photoFileRule(): array
    {
        return ['file', 'mimes:'.self::PHOTO_MIMES, 'mimetypes:image/jpeg,image/png,image/webp', 'max:'.self::PHOTO_MAX_KB];
    }

    /** @return array<string, string> */
    private function photoFileMessages(string $name): array
    {
        $type = "\"{$name}\" must be a JPG, PNG or WEBP image.";

        return [
            'photo.file' => "\"{$name}\" did not upload. Try choosing it again.",
            'photo.mimes' => $type,
            'photo.mimetypes' => $type,
            'photo.max' => "\"{$name}\" is larger than 2 MB. Choose a smaller photo.",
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
