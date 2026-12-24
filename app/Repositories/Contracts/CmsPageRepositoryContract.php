<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Models\CmsPage;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

interface CmsPageRepositoryContract
{
    /** Every page, for the admin list. */
    public function listQuery(): Builder;

    public function find(int $id): ?CmsPage;

    public function findBySlug(string $slug): ?CmsPage;

    /** Pages with this title; two may share one. @return Collection<int, CmsPage> */
    public function titled(string $title): Collection;

    /** A published page only — what the storefront may show. */
    public function findPublishedBySlug(string $slug): ?CmsPage;

    /** slug => title of every published page, cached, for the footer. @return array<string, string> */
    public function publishedLinks(): array;

    /** Drops the cached footer links after a write. */
    public function forgetLinks(): void;
}
