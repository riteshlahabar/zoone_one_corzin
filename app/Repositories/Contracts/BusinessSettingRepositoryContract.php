<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Models\BusinessSetting;

/** The one read path for business settings: cached, never null. */
interface BusinessSettingRepositoryContract
{
    /** The saved row, or an unsaved model holding the defaults. */
    public function current(): BusinessSetting;

    /** The stored row only, for the writer. */
    public function stored(): ?BusinessSetting;

    /** Drops the cache and the per-request memo after a write. */
    public function forget(): void;
}
