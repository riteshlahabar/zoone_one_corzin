<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Enums\PumpDetail;
use App\Enums\PumpFacilityStatus;
use App\Pump\PumpOwner;
use App\Repositories\Contracts\PumpDetailRepositoryContract;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

final class PumpDetailRepository implements PumpDetailRepositoryContract
{
    public function offeredCount(int $sellerId): int
    {
        $active = fn (PumpDetail $what): Builder => $this->rows($what, PumpOwner::store($sellerId))->where('is_active', true);

        return $active(PumpDetail::Fuel)->count()
            + $active(PumpDetail::Charger)->count()
            + $active(PumpDetail::Facility)->where('status', PumpFacilityStatus::Available->value)->count();
    }

    public function rows(PumpDetail $what, PumpOwner $owner): Builder
    {
        return $owner->own($what->model()::query());
    }

    public function find(PumpDetail $what, PumpOwner $owner, int $id): ?Model
    {
        return $this->rows($what, $owner)->find($id);
    }
}
