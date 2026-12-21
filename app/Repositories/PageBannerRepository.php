<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Enums\PageBannerPage;
use App\Models\PageBanner;
use App\Repositories\Contracts\PageBannerRepositoryContract;
use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * The landing pages read their banner on every view, so the active ones are
 * cached forever, as home banners are. SavePageBannerAction and
 * SetPageBannerActiveAction call forget().
 */
final class PageBannerRepository implements PageBannerRepositoryContract
{
    private const CACHE_KEY = 'page_banners.active';

    public function byPage(): array
    {
        return PageBanner::query()
            ->whereIn('page', PageBannerPage::keys())
            ->get()
            ->keyBy(fn (PageBanner $banner): string => $banner->page->value)
            ->all();
    }

    public function find(PageBannerPage $page): ?PageBanner
    {
        return PageBanner::query()->where('page', $page->value)->first();
    }

    public function activeFor(PageBannerPage $page): ?array
    {
        try {
            $active = Cache::rememberForever(self::CACHE_KEY, fn (): array => $this->activeRows());
        } catch (Throwable) {
            // Not migrated yet: every page keeps its own colours.
            return null;
        }

        return $active[$page->value] ?? null;
    }

    public function forget(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    /** @return array<string, array{image_path: string, mobile_image_path: ?string}> */
    private function activeRows(): array
    {
        return PageBanner::query()
            ->whereIn('page', PageBannerPage::keys())
            ->where('is_active', true)
            ->whereNotNull('image_path')
            ->get()
            ->mapWithKeys(fn (PageBanner $banner): array => [$banner->page->value => [
                'image_path' => (string) $banner->image_path,
                'mobile_image_path' => $banner->mobile_image_path,
            ]])
            ->all();
    }
}
