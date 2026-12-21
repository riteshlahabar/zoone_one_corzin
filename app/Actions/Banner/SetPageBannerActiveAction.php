<?php

declare(strict_types=1);

namespace App\Actions\Banner;

use App\Enums\PageBannerPage;
use App\Repositories\Contracts\PageBannerRepositoryContract;
use RuntimeException;

/** Shows a landing page's banner image, or goes back to the page's own colours. */
final class SetPageBannerActiveAction
{
    public function __construct(private readonly PageBannerRepositoryContract $banners) {}

    public function handle(PageBannerPage $page, bool $active): void
    {
        $banner = $this->banners->find($page);

        if ($active && blank($banner?->image_path)) {
            throw new RuntimeException(SavePageBannerAction::needsImage($page));
        }

        $banner?->update(['is_active' => $active]);
        $this->banners->forget();
    }
}
