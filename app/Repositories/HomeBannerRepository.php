<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Enums\HomeBannerLinkType;
use App\Models\Category;
use App\Models\HomeBanner;
use App\Repositories\Contracts\HomeBannerRepositoryContract;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * The storefront reads banners on every home page view, so every active
 * banner is cached forever (the `database` store in production).
 * SaveHomeBannerAction and DeleteHomeBannerAction call forget().
 */
final class HomeBannerRepository implements HomeBannerRepositoryContract
{
    private const CACHE_KEY = 'home_banners.active';

    public function listQuery(): Builder
    {
        return HomeBanner::query();
    }

    public function find(int $id): ?HomeBanner
    {
        return HomeBanner::query()->find($id);
    }

    public function forHome(): array
    {
        try {
            return Cache::rememberForever(self::CACHE_KEY, fn (): array => $this->activeRows());
        } catch (Throwable) {
            // Not migrated yet: the hero keeps its placeholders.
            return [];
        }
    }

    public function forget(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    /** @return list<array<string, mixed>> */
    private function activeRows(): array
    {
        $banners = HomeBanner::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $categoryIds = $banners
            ->filter(fn (HomeBanner $b): bool => $b->link_type === HomeBannerLinkType::Category)
            ->pluck('link_target_id')->filter()->unique()->all();
        $slugs = $categoryIds === []
            ? []
            : Category::query()->whereIn('id', $categoryIds)->where('is_active', true)->pluck('slug', 'id')->all();

        return $banners->map(fn (HomeBanner $b): array => [
            'image_path' => (string) $b->image_path,
            'mobile_image_path' => $b->mobile_image_path,
            'link_type' => $b->link_type->value,
            'link_target_id' => $b->link_target_id,
            'link_url' => $b->link_url,
            'category_slug' => $slugs[$b->link_target_id] ?? null,
        ])->values()->all();
    }
}
