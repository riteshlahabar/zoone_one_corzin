<?php

declare(strict_types=1);

namespace App\Actions\Banner;

use App\Actions\Banner\Data\HomeBannerData;
use App\Models\HomeBanner;
use App\Pictures\PicturePurpose;
use App\Pictures\PictureStore;
use App\Pictures\ReducedPicture;
use App\Pictures\SmallCopy;
use App\Repositories\Contracts\HomeBannerRepositoryContract;
use App\Support\BannerImagePath;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * Create or edit a home banner.
 *
 * Images are reduced and stored by PictureStore on the public disk under
 * `banners/` with a random name. The desktop image is required;
 * the mobile image is optional and can be replaced or removed. A replaced or removed file is deleted once the
 * banner is saved (each file belongs to one banner only).
 */
final class SaveHomeBannerAction
{
    public const DIR = BannerImagePath::DIR;

    public const DISK = 'public';

    public const MIMES = ['jpg', 'jpeg', 'png', 'webp'];

    public const MAX_KILOBYTES = PictureStore::MAX_KILOBYTES;

    public function __construct(
        private readonly HomeBannerRepositoryContract $banners,
        private readonly PictureStore $pictures,
    ) {}

    public function handle(
        HomeBannerData $data,
        ?UploadedFile $image = null,
        ?HomeBanner $banner = null,
        ?UploadedFile $mobileImage = null,
        bool $removeMobileImage = false,
    ): HomeBanner {
        $banner ??= new HomeBanner;
        $old = [$banner->image_path, $banner->mobile_image_path];

        // Both are checked before either is written.
        $desktop = $image === null ? null : $this->pictures->prepare($image, PicturePurpose::BannerDesktop);
        $mobile = $mobileImage === null ? null : $this->pictures->prepare($mobileImage, PicturePurpose::BannerMobile);

        $banner->fill($data->toAttributes());

        if ($desktop !== null) {
            $banner->image_path = $this->store($desktop);
        }

        if ($mobile !== null) {
            $banner->mobile_image_path = $this->store($mobile);
        } elseif ($removeMobileImage) {
            $banner->mobile_image_path = null;
        }

        if (blank($banner->image_path)) {
            throw new RuntimeException('A banner needs a desktop image.');
        }

        $banner->save();

        foreach ($old as $path) {
            if (BannerImagePath::isSafe($path) && ! in_array($path, [$banner->image_path, $banner->mobile_image_path], true)) {
                Storage::disk(self::DISK)->delete(SmallCopy::with($path));
            }
        }

        $this->banners->forget();

        return $banner;
    }

    private function store(ReducedPicture $picture): string
    {
        return $this->pictures->write($picture, self::DISK, self::DIR, bin2hex(random_bytes(16)));
    }
}
