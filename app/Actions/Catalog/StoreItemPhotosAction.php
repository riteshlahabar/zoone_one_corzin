<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\Actions\Catalog\Data\ItemPhotoReplacement;
use App\Enums\ItemKind;
use App\Pictures\PicturePurpose;
use App\Pictures\PictureStore;
use App\Pictures\SmallCopy;
use App\Support\ItemPhotoUrl;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Turns the photos a seller chose, in their order, into stored paths. New
 * files go to the public disk (public/uploads) under `products/{sellerId}/`
 * or `services/{sellerId}/` with a random name. No row is written: a photo is
 * shown to customers only once SaveItemPhotosAction gives it to an item.
 *
 * A path or replacement is accepted only when it is one of $known, which the
 * caller reads from the database — a path sent from a browser can never
 * attach, replace or delete any other file.
 */
final class StoreItemPhotosAction
{
    public const MAX = 8;

    public function __construct(private readonly PictureStore $pictures) {}

    /**
     * @param  list<string|UploadedFile|ItemPhotoReplacement>  $ordered  cover first
     * @param  list<string>  $known  the paths this item may keep
     * @return list<string>
     */
    public function handle(int $sellerId, ?ItemKind $kind, array $ordered, array $known): array
    {
        $disk = Storage::disk('public');
        $paths = [];
        $written = [];

        try {
            foreach ($this->accepted($ordered, $known) as $entry) {
                if (is_string($entry)) {
                    $paths[] = $entry;

                    continue;
                }

                $file = $entry instanceof ItemPhotoReplacement ? $entry->file : $entry;
                // One at a time: reduced and written before the next is opened.
                $path = $this->pictures->store($file, PicturePurpose::ItemPhoto, 'public', ItemPhotoUrl::folderFor($sellerId, $kind));
                $written[] = $path;
                $paths[] = $path;
            }
        } catch (Throwable $e) {
            $disk->delete(SmallCopy::with($written));

            throw $e;
        }

        // A caller saving several things at once may still undo this one.
        DB::afterRollBack(fn () => $disk->delete(SmallCopy::with($written)));

        return $paths;
    }

    /**
     * The entries to write: unknown or repeated paths are dropped; a known
     * photo neither kept nor replaced is removed.
     *
     * @param  list<mixed>  $ordered
     * @param  list<string>  $known
     * @return list<string|UploadedFile|ItemPhotoReplacement>
     */
    private function accepted(array $ordered, array $known): array
    {
        $entries = [];
        $accounted = [];

        foreach ($ordered as $entry) {
            $claim = $entry instanceof ItemPhotoReplacement ? $entry->replaces : (is_string($entry) ? $entry : null);

            if ($claim !== null && (! in_array($claim, $known, true) || in_array($claim, $accounted, true))) {
                continue;
            }

            if ($claim !== null) {
                $accounted[] = $claim;
                $entries[] = $entry;
            } elseif ($entry instanceof UploadedFile) {
                $entries[] = $entry;
            }
        }

        if (count($entries) > self::MAX) {
            throw ValidationException::withMessages([
                'photoOrder' => 'An item can have at most '.self::MAX.' photos.',
            ]);
        }

        return $entries;
    }
}
