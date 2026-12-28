<?php

declare(strict_types=1);

namespace Modules\Seller\Catalog\Livewire\Concerns;

use App\Actions\Catalog\Data\ItemPhotoReplacement;
use App\Actions\Catalog\SaveItemPhotosAction;
use App\Livewire\Concerns\WithGuardedUploads;
use App\Models\Item;
use App\Support\Approval\ProductContents;
use App\Support\ItemPhotoUrl;
use Illuminate\Http\UploadedFile;
use Livewire\Attributes\Locked;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

/**
 * The Photos section of the seller item and service forms, and of one
 * variation in the Variations card: pick several files, see thumbnails,
 * reorder and choose the cover (always the first). Each tile can
 * be replaced (the file swaps in place) or removed (rule 5); an old or
 * removed file is deleted on save.
 * The variation rows of the Add item screen (CollectsNewVariantPhotos) and
 * the rooms of a room type (PhotographsRooms) use its checks and its file
 * store too.
 * Nothing is stored until the form is saved; SaveItemPhotosAction then
 * writes files and rows.
 *
 * Photos are referred to by token only. Existing paths sit in a #[Locked]
 * map the browser cannot change, and the Action re-checks them against the
 * item's own rows anyway.
 */
trait HandlesItemPhotos
{
    use ValidatesItemPhotos, WithGuardedUploads;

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
        $this->loadPhotoPaths(ProductContents::photos($item));
    }

    /** @param  list<string>  $paths  read from the database, cover first */
    private function loadPhotoPaths(array $paths): void
    {
        foreach ($paths as $index => $path) {
            $this->storedPhotos['s'.$index] = $path;
            $this->photoOrder[] = 's'.$index;
        }
    }

    private function resetPhotos(): void
    {
        $this->reset('storedPhotos', 'newPhotos', 'replacementPhotos', 'photoOrder', 'incomingPhotos', 'failedUploads');
    }

    public function updatedIncomingPhotos(): void
    {
        $files = $this->incomingPhotos;
        $this->incomingPhotos = [];
        $this->photoOrder = $this->takePhotos($files, $this->photoOrder, 'incomingPhotos');
    }

    /**
     * Each chosen file is checked on its own, so one bad file names itself
     * under $field, the input it was chosen in.
     *
     * @param  array<int, mixed>  $files
     * @param  list<string>  $order  the tokens already there
     * @return list<string> with the accepted files added at the end
     */
    private function takePhotos(array $files, array $order, string $field): array
    {
        $this->resetValidation($field);
        $problems = [];
        $refused = [];

        foreach ($files as $file) {
            $name = $file instanceof UploadedFile ? $file->getClientOriginalName() : 'That file';

            if (count($order) >= SaveItemPhotosAction::MAX) {
                $problems[] = "\"{$name}\" was not added: you can add at most ".SaveItemPhotosAction::MAX.' photos.';

                continue;
            }

            $check = validator(['photo' => $file], ['photo' => $this->photoFileRule()], $this->photoFileMessages($name));

            if ($check->fails()) {
                $problems[] = $refused[] = $check->errors()->first('photo');

                continue;
            }

            $token = 'n'.(++$this->photoCounter);
            $this->newPhotos[$token] = $file;
            $order[] = $token;
        }

        foreach ($problems as $problem) {
            $this->addError($field, $problem);
        }

        // A refused file holds the save back until it is replaced or removed.
        if ($refused !== []) {
            $this->failUpload($field, implode(' ', $refused));
        }

        if ($problems !== []) {
            $this->dispatch('crud-focus-invalid', field: $field);
        }

        return $order;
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

        if (! $this->holdsPhoto($token)) {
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
        $this->forgetPhoto($token);
    }

    public function movePhoto(string $token, int $by): void
    {
        $this->photoOrder = $this->orderMoving($this->photoOrder, $token, $by);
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

    /** Has this screen a tile for the photo? One with more photos than $photoOrder says so for those too. */
    protected function holdsPhoto(string $token): bool
    {
        return in_array($token, $this->photoOrder, true);
    }

    private function forgetPhoto(string $token): void
    {
        unset($this->newPhotos[$token]);
        $this->forgetFailedUpload('replacementPhotos.'.$token);
    }

    /**
     * @param  list<string>  $order
     * @return list<string> with the token one place to the left (below 0) or right
     */
    private function orderMoving(array $order, string $token, int $by): array
    {
        $from = array_search($token, $order, true);
        $to = is_int($from) ? $from + ($by < 0 ? -1 : 1) : -1;

        if ($to >= 0 && $to < count($order)) {
            [$order[$from], $order[$to]] = [$order[$to], $order[$from]];
        }

        return $order;
    }

    /** @return list<array{token: string, url: ?string, name: string}> for the view */
    public function photoTiles(): array
    {
        return $this->tilesFor($this->photoOrder);
    }

    /**
     * @param  list<string>  $order
     * @return list<array{token: string, url: ?string, name: string}>
     */
    private function tilesFor(array $order): array
    {
        $tiles = [];

        foreach ($order as $token) {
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

    /**
     * Called after the item is saved: cover first, then the rest.
     *
     * @param  list<string>|null  $order  a variation row's tokens; the Photos section's when null
     */
    private function persistPhotos(Item $item, ?array $order = null): void
    {
        app(SaveItemPhotosAction::class)->handle($item, $this->orderedPhotos($order));
    }

    /**
     * @param  list<string>|null  $order
     * @return list<string|UploadedFile|ItemPhotoReplacement>
     */
    private function orderedPhotos(?array $order = null): array
    {
        $ordered = [];

        foreach ($order ?? $this->photoOrder as $token) {
            $stored = $this->storedPhotos[$token] ?? null;
            $upload = $this->newPhotos[$token] ?? null;

            if ($upload instanceof UploadedFile) {
                $ordered[] = $stored === null ? $upload : new ItemPhotoReplacement($stored, $upload);
            } elseif ($stored !== null) {
                $ordered[] = $stored;
            }
        }

        return $ordered;
    }
}
