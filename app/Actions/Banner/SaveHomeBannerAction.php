<?php

declare(strict_types=1);

namespace App\Actions\Banner;

use App\Actions\Banner\Data\HomeBannerData;
use App\Models\HomeBanner;
use App\Repositories\Contracts\HomeBannerRepositoryContract;
use App\Support\BannerImagePath;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * Create or edit a home banner.
 *
 * The image goes to the public disk under `banners/` with a random name and
 * an extension guessed from the content — the uploader never picks the path.
 * Mime and size are validated by the screen and re-checked here against the
 * real file. A replaced image is deleted once the new one is saved.
 *
 * $copyFrom is for the import only: an existing `banners/` file is copied to
 * a new random name, so two banners never share (and later delete) one file.
 */
final class SaveHomeBannerAction
{
    public const DIR = BannerImagePath::DIR;

    public const DISK = 'public';

    public const MIMES = ['jpg', 'jpeg', 'png', 'webp'];

    public const MAX_KILOBYTES = 2048;

    public function __construct(private readonly HomeBannerRepositoryContract $banners) {}

    public function handle(HomeBannerData $data, ?UploadedFile $image = null, ?HomeBanner $banner = null, ?string $copyFrom = null): HomeBanner
    {
        $banner ??= new HomeBanner;
        $oldPath = $banner->image_path;

        $banner->fill($data->toAttributes());

        if ($image !== null) {
            $banner->image_path = $this->store($image);
        } elseif ($copyFrom !== null && ! $banner->exists) {
            $banner->image_path = $this->copy($copyFrom);
        }

        if (blank($banner->image_path)) {
            throw new RuntimeException('A banner needs an image.');
        }

        $banner->save();

        if (BannerImagePath::isSafe($oldPath) && $oldPath !== $banner->image_path) {
            Storage::disk(self::DISK)->delete($oldPath);
        }

        $this->banners->forget();

        return $banner;
    }

    /** Whether $path names a file this feature stored: banners/<name>.<image ext>. */
    public static function isStoredImagePath(string $path): bool
    {
        return BannerImagePath::isSafe($path) && Storage::disk(self::DISK)->exists($path);
    }

    private function store(UploadedFile $file): string
    {
        $extension = strtolower((string) $file->guessExtension());

        if (! in_array($extension, self::MIMES, true)) {
            throw new RuntimeException('Upload a JPG, PNG or WebP image.');
        }

        if ($file->getSize() > self::MAX_KILOBYTES * 1024) {
            throw new RuntimeException('The banner image must be 2 MB or smaller.');
        }

        $path = $file->storeAs(self::DIR, $this->randomName($extension), self::DISK);

        if ($path === false) {
            throw new RuntimeException('The image could not be stored. Please try again.');
        }

        return $path;
    }

    private function copy(string $from): string
    {
        if (! self::isStoredImagePath($from)) {
            throw new RuntimeException('That image file does not exist under banners/.');
        }

        $to = self::DIR.'/'.$this->randomName(strtolower(pathinfo($from, PATHINFO_EXTENSION)));
        Storage::disk(self::DISK)->copy($from, $to);

        return $to;
    }

    private function randomName(string $extension): string
    {
        return bin2hex(random_bytes(16)).'.'.$extension;
    }
}
