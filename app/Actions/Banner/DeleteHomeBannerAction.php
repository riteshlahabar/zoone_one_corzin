<?php

declare(strict_types=1);

namespace App\Actions\Banner;

use App\Models\HomeBanner;
use App\Pictures\SmallCopy;
use App\Repositories\Contracts\HomeBannerRepositoryContract;
use App\Support\BannerImagePath;
use Illuminate\Support\Facades\Storage;

/** Deletes a home banner, its image files, and the cached hero list. */
final class DeleteHomeBannerAction
{
    public function __construct(private readonly HomeBannerRepositoryContract $banners) {}

    public function handle(HomeBanner $banner): void
    {
        $paths = [$banner->image_path, $banner->mobile_image_path];
        $banner->delete();

        foreach ($paths as $path) {
            if (BannerImagePath::isSafe($path)) {
                Storage::disk(SaveHomeBannerAction::DISK)->delete(SmallCopy::with($path));
            }
        }

        $this->banners->forget();
    }
}
