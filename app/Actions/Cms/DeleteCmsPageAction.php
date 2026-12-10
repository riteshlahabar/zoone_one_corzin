<?php

declare(strict_types=1);

namespace App\Actions\Cms;

use App\Models\CmsPage;
use App\Repositories\Contracts\CmsPageRepositoryContract;

/** Deletes a content page and drops it from the footer. */
final class DeleteCmsPageAction
{
    public function __construct(private readonly CmsPageRepositoryContract $pages) {}

    public function handle(CmsPage $page): void
    {
        $page->delete();
        $this->pages->forgetLinks();
    }
}
