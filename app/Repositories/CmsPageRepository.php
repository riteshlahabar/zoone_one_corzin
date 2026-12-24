<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\CmsPage;
use App\Repositories\Contracts\CmsPageRepositoryContract;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Cache;
use Throwable;

final class CmsPageRepository implements CmsPageRepositoryContract
{
    private const LINKS_KEY = 'cms_pages.published_links';

    public function listQuery(): Builder
    {
        return CmsPage::query()->select(['id', 'title', 'slug', 'is_published', 'updated_at']);
    }

    public function find(int $id): ?CmsPage
    {
        return CmsPage::query()->find($id);
    }

    public function findBySlug(string $slug): ?CmsPage
    {
        return CmsPage::query()->where('slug', $slug)->first();
    }

    public function titled(string $title): Collection
    {
        return CmsPage::query()->where('title', trim($title))->get();
    }

    public function findPublishedBySlug(string $slug): ?CmsPage
    {
        return CmsPage::query()->published()->where('slug', $slug)->first();
    }

    public function publishedLinks(): array
    {
        try {
            return Cache::rememberForever(self::LINKS_KEY, fn (): array => CmsPage::query()
                ->published()
                ->orderBy('id')
                ->pluck('title', 'slug')
                ->all());
        } catch (Throwable) {
            // Not migrated yet: the footer renders without the links.
            return [];
        }
    }

    public function forgetLinks(): void
    {
        Cache::forget(self::LINKS_KEY);
    }
}
