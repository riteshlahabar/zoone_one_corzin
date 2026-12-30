<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Models\TraderDetail;
use App\Trader\TraderOwner;

interface TraderDetailRepositoryContract
{
    /** With the subcategories it deals in; null until the details are filled in. */
    public function of(TraderOwner $owner): ?TraderDetail;
}
