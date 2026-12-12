<?php

declare(strict_types=1);

namespace App\Actions\Seller;

use App\Actions\Seller\Data\StoreStorefrontData;
use App\Models\Seller;
use App\Support\StoreImagePath;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * A seller updating its public face: description, prep time, logo, cover.
 *
 * Images go to the public disk (public/uploads) under a generated name in
 * `stores/{id}/`, so the client filename never picks the path or the
 * extension. Mime and size are validated by the screen and re-checked here
 * against the real file, because a rule only a form enforces is a rule the
 * next caller forgets. A saved image can be replaced or removed (rule 5);
 * the old file is deleted either way.
 */
final class UpdateStoreStorefrontAction
{
    /** Extensions guessed from the file's content, not its name. */
    public const MIMES = ['jpg', 'jpeg', 'png', 'webp'];

    public const LOGO_MAX_KILOBYTES = 1024;

    public const COVER_MAX_KILOBYTES = 3072;

    public const DESCRIPTION_MAX = 1000;

    public function handle(Seller $seller, StoreStorefrontData $data): Seller
    {
        $attributes = [
            'description' => $data->description === null ? null : mb_substr($data->description, 0, self::DESCRIPTION_MAX),
            'prep_minutes' => max(1, $data->prepMinutes),
        ];

        $attributes['logo_path'] = $this->nextPath($seller, 'logo', $seller->logo_path, $data->logo, self::LOGO_MAX_KILOBYTES, $data->removeLogo);
        $attributes['cover_path'] = $this->nextPath($seller, 'cover', $seller->cover_path, $data->cover, self::COVER_MAX_KILOBYTES, $data->removeCover);

        $seller->update($attributes);

        return $seller->refresh();
    }

    /** The path the column should hold after this save; old files are cleaned up. */
    private function nextPath(Seller $seller, string $kind, ?string $current, ?UploadedFile $upload, int $maxKb, bool $remove): ?string
    {
        if ($upload !== null) {
            $this->guard($upload, $maxKb);

            $path = $upload->storeAs(
                StoreImagePath::directory((int) $seller->getKey()),
                $kind.'-'.bin2hex(random_bytes(12)).'.'.strtolower((string) $upload->guessExtension()),
                'public',
            );

            if ($path === false) {
                throw new RuntimeException('The image could not be stored. Please try again.');
            }

            $this->discard($seller, $current);

            return $path;
        }

        if ($remove) {
            $this->discard($seller, $current);

            return null;
        }

        return $current;
    }

    private function guard(UploadedFile $file, int $maxKb): void
    {
        if (! in_array(strtolower((string) $file->guessExtension()), self::MIMES, true)) {
            throw new RuntimeException('Upload a JPG, PNG or WebP image.');
        }

        if ($file->getSize() > $maxKb * 1024) {
            throw new RuntimeException('That image is larger than '.($maxKb / 1024).' MB.');
        }
    }

    /** Only a file this action wrote for this store is ever deleted. */
    private function discard(Seller $seller, ?string $path): void
    {
        if (StoreImagePath::isSafe($path, (int) $seller->getKey())) {
            Storage::disk('public')->delete($path);
        }
    }
}
