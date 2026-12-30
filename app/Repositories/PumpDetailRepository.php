<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Enums\PumpFacilityStatus;
use App\Models\PumpCharger;
use App\Models\PumpFacility;
use App\Models\PumpFuel;
use App\Pump\PumpOwner;
use App\Repositories\Contracts\PumpDetailRepositoryContract;
use Illuminate\Database\Eloquent\Builder;

final class PumpDetailRepository implements PumpDetailRepositoryContract
{
    public function offeredCount(int $sellerId): int
    {
        $owner = PumpOwner::store($sellerId);

        return $this->fuels($owner)->where('is_active', true)->count()
            + $this->chargers($owner)->where('is_active', true)->count()
            + $this->facilities($owner)->where('is_active', true)->where('status', PumpFacilityStatus::Available->value)->count();
    }

    public function fuels(PumpOwner $owner): Builder
    {
        return $owner->own(PumpFuel::query());
    }

    public function chargers(PumpOwner $owner): Builder
    {
        return $owner->own(PumpCharger::query());
    }

    public function facilities(PumpOwner $owner): Builder
    {
        return $owner->own(PumpFacility::query());
    }
}
