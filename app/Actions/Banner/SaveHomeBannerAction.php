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
 * Images go to the public disk under `banners/` with a random name and an
 * extension guessed from the content — the uploader never picks the path.
 * Mime and size are validated by the screen and re-checked here against the
 * real file. The desktop image is required; the mobile image is optional and
 * can be replaced or removed. A replaced or removed file is deleted once the
 * banner is saved (each file belongs to one banner only).
 */
final class SaveHomeBannerAction
{
    public const DIR = BannerImagePath::DIR;

    public const DISK = 'public';

    public const MIMES = ['jpg', 'jpeg', 'png', 'webp'];

    public const MAX_KILOBYTES = 2048;

    public function __construct(private readonly HomeBannerRepositoryContract $banners) {}

    public function handle(
        HomeBannerData $data,
        ?UploadedFile $image = null,
        ?HomeBanner $banner = null,
        ?UploadedFile $mobileImage = null,
        bool $removeMobileImage = false,
    ): HomeBanner {
        $banner ??= new HomeBanner;
        $old = [$banner->image_path, $banner->mobile_image_path];

        $banner->fill($data->toAttributes());

        if ($image !== null) {
            $banner->image_path = $this->store($image);
        }

        if ($mobileImage !== null) {
            $banner->mobile_image_path = $this->store($mobileImage);
        } elseif ($removeMobileImage) {
            $banner->mobile_image_path = null;
        }

        if (blank($banner->image_path)) {
            throw new RuntimeException('A banner needs a desktop image.');
        }

        $banner->save();

        foreach ($old as $path) {
            if (BannerImagePath::isSafe($path) && ! in_array($path, [$banner->image_path, $banner->mobile_image_path], true)) {
                Storage::disk(self::DISK)->delete($path);
            }
        }

        $this->banners->forget();

        return $banner;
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

        $path = $file->storeAs(self::DIR, bin2hex(random_bytes(16)).'.'.$extension, self::DISK);

        if ($path === false) {
            throw new RuntimeException('The image could not be stored. Please try again.');
        }

        return $path;
    }
}
