<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Models\ReviewSetting;

interface ReviewSettingRepositoryContract
{
    /** The saved row, or an unsaved one holding the defaults. Never null. */
    public function current(): ReviewSetting;
}
