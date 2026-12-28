<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Models\SeoSetting;

/** The home page's title, description and keywords for Google. */
interface SeoSettingRepositoryContract
{
    /** The saved row, cached. Null until the admin saves one. */
    public function current(): ?SeoSetting;

    /** The stored row only, for the writer. */
    public function stored(): ?SeoSetting;

    /** Drops the cache after a write. */
    public function forget(): void;
}
