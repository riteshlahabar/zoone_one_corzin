<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Enums\HomeBannerLinkType;
use App\Models\Category;
use App\Models\HomeBanner;
use App\Repositories\Contracts\HomeBannerRepositoryContract;
use Carbon\CarbonImmutable;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * The storefront reads banners on every home page view, so every active
 * banner is cached forever (the `database` store in production) and the
 * date window is applied on read — a cached window cannot go stale.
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

    public function forHome(DateTimeInterface $now): array
    {
        try {
            $rows = Cache::rememberForever(self::CACHE_KEY, fn (): array => $this->activeRows());
        } catch (Throwable) {
            // Not migrated yet: the hero keeps its placeholders.
            return [];
        }

        $at = CarbonImmutable::instance($now)->format('Y-m-d H:i:s');

        return array_values(array_map(
            fn (array $row): array => array_diff_key($row, ['starts_at' => 1, 'ends_at' => 1]),
            array_filter($rows, fn (array $row): bool => ($row['starts_at'] === null || $row['starts_at'] <= $at)
                && ($row['ends_at'] === null || $row['ends_at'] > $at)),
        ));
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
            'title' => $b->title,
            'link_type' => $b->link_type->value,
            'link_target_id' => $b->link_target_id,
            'link_url' => $b->link_url,
            'category_slug' => $slugs[$b->link_target_id] ?? null,
            'starts_at' => $b->starts_at?->format('Y-m-d H:i:s'),
            'ends_at' => $b->ends_at?->format('Y-m-d H:i:s'),
        ])->values()->all();
    }
}
