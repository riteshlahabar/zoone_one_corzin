<?php

declare(strict_types=1);

namespace App\Actions\Banner;

use App\Enums\PageBannerPage;
use App\Models\PageBanner;
use App\Pictures\PicturePurpose;
use App\Pictures\PictureStore;
use App\Pictures\ReducedPicture;
use App\Pictures\SmallCopy;
use App\Repositories\Contracts\PageBannerRepositoryContract;
use App\Support\BannerImagePath;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * Saves one landing page's top banner. Images are stored exactly as home
 * banners are (same folder, disk and limits); a replaced or removed file is
 * deleted once the row is saved. Switched on, it needs a desktop image.
 */
final class SavePageBannerAction
{
    public function __construct(
        private readonly PageBannerRepositoryContract $banners,
        private readonly PictureStore $pictures,
    ) {}

    public function handle(
        PageBannerPage $page,
        bool $active,
        ?UploadedFile $image = null,
        ?UploadedFile $mobileImage = null,
        bool $removeImage = false,
        bool $removeMobileImage = false,
    ): PageBanner {
        $banner = $this->banners->find($page) ?? new PageBanner(['page' => $page]);
        $old = [$banner->image_path, $banner->mobile_image_path];

        if ($active && $image === null && ($removeImage || blank($banner->image_path))) {
            throw new RuntimeException(self::needsImage($page));
        }

        // Both are checked before either is written.
        $desktop = $image === null ? null : $this->pictures->prepare($image, PicturePurpose::BannerDesktop);
        $mobile = $mobileImage === null ? null : $this->pictures->prepare($mobileImage, PicturePurpose::BannerMobile);

        $banner->is_active = $active;
        $banner->image_path = $desktop !== null ? $this->store($desktop) : ($removeImage ? null : $banner->image_path);
        $banner->mobile_image_path = $mobile !== null ? $this->store($mobile) : ($removeMobileImage ? null : $banner->mobile_image_path);
        $banner->save();

        foreach ($old as $path) {
            if (BannerImagePath::isSafe($path) && ! in_array($path, [$banner->image_path, $banner->mobile_image_path], true)) {
                Storage::disk(SaveHomeBannerAction::DISK)->delete(SmallCopy::with($path));
            }
        }

        $this->banners->forget();

        return $banner;
    }

    public static function needsImage(PageBannerPage $page): string
    {
        return "Upload a desktop image for {$page->label()} first, then switch the banner on.";
    }

    private function store(ReducedPicture $picture): string
    {
        return $this->pictures->write($picture, SaveHomeBannerAction::DISK, SaveHomeBannerAction::DIR, bin2hex(random_bytes(16)));
    }
}
