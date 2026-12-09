<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\Category;
use App\Models\GstRate;
use App\Models\Item;
use App\Repositories\Contracts\GstRateRepositoryContract;
use Illuminate\Database\Eloquent\Builder;

final class GstRateRepository implements GstRateRepositoryContract
{
    public function listQuery(): Builder
    {
        return GstRate::query()->addSelect([
            'items_count' => Item::query()->selectRaw('count(*)')->whereColumn('items.gst_rate_id', 'gst_rates.id'),
        ]);
    }

    public function find(int $id): ?GstRate
    {
        return GstRate::query()->find($id);
    }

    public function options(): array
    {
        return GstRate::query()->active()->orderBy('rate_bps')->pluck('name', 'id')->all();
    }

    public function usageCount(GstRate $rate): int
    {
        return Item::query()->where('gst_rate_id', $rate->id)->count()
            + Category::query()->where('default_gst_rate_id', $rate->id)->count();
    }
}
