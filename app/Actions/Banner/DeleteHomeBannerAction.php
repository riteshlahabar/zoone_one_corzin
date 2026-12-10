<?php

declare(strict_types=1);

namespace App\Actions\Banner;

use App\Models\HomeBanner;
use App\Repositories\Contracts\HomeBannerRepositoryContract;
use App\Support\BannerImagePath;
use Illuminate\Support\Facades\Storage;

/** Deletes a home banner, its image file, and the cached hero list. */
final class DeleteHomeBannerAction
{
    public function __construct(private readonly HomeBannerRepositoryContract $banners) {}

    public function handle(HomeBanner $banner): void
    {
        $path = $banner->image_path;
        $banner->delete();

        if (BannerImagePath::isSafe($path)) {
            Storage::disk(SaveHomeBannerAction::DISK)->delete($path);
        }

        $this->banners->forget();
    }
}
