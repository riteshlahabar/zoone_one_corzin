<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\TraderDetail;
use App\Repositories\Contracts\TraderDetailRepositoryContract;
use App\Trader\TraderOwner;

final class TraderDetailRepository implements TraderDetailRepositoryContract
{
    public function of(TraderOwner $owner): ?TraderDetail
    {
        return $owner->scope(TraderDetail::query())->with('dealsIn:id,name,parent_id,is_active')->first();
    }
}
