<?php

declare(strict_types=1);

namespace App\Actions\Cms;

use App\Models\CmsPage;
use App\Repositories\Contracts\CmsPageRepositoryContract;
use Illuminate\Support\Str;

/**
 * Create or edit a content page. The body is stored as written; it is
 * sanitised on every render (CmsPage::safeBody), so a whitelist change
 * applies to old pages too.
 */
final class SaveCmsPageAction
{
    public function __construct(private readonly CmsPageRepositoryContract $pages) {}

    public function handle(string $title, string $slug, string $body, bool $isPublished, ?CmsPage $page = null): CmsPage
    {
        $page ??= new CmsPage;
        $page->fill([
            'title' => trim($title),
            'slug' => Str::slug(trim($slug) !== '' ? $slug : $title),
            'body' => $body,
            'is_published' => $isPublished,
        ])->save();

        $this->pages->forgetLinks();

        return $page;
    }
}
