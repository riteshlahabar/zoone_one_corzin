<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Models\HomeBanner;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Builder;

interface HomeBannerRepositoryContract
{
    /** Every banner, for the admin list. */
    public function listQuery(): Builder;

    public function find(int $id): ?HomeBanner;

    /**
     * Active banners whose window contains $now, in sort order, read from a
     * forever cache of every active banner.
     *
     * @return list<array{image_path: string, title: ?string, link_type: string, link_target_id: ?int, link_url: ?string, category_slug: ?string}>
     */
    public function forHome(DateTimeInterface $now): array;

    /** Drops the cached list after a write. */
    public function forget(): void;
}
