<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Enums\PageBannerPage;
use App\Models\PageBanner;

interface PageBannerRepositoryContract
{
    /** @return array<string, PageBanner> saved banners by page key; a page never edited has none */
    public function byPage(): array;

    public function find(PageBannerPage $page): ?PageBanner;

    /**
     * The page's banner when it is switched on, read from a forever cache.
     *
     * @return array{image_path: string, mobile_image_path: ?string}|null
     */
    public function activeFor(PageBannerPage $page): ?array;

    /** Drops the cached banners after a write. */
    public function forget(): void;
}
