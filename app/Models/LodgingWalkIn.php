<?php

declare(strict_types=1);

namespace App\Models;

use App\Lodging\Stay;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A room taken by guests without a booking, from check_in up to, not
 * including, the night of check_out. The days are written as Y-m-d, only by
 * AddRoomWalkInAction and EndRoomWalkInAction.
 */
#[Fillable(['lodging_room_id', 'check_in', 'check_out'])]
class LodgingWalkIn extends Model
{
    protected function casts(): array
    {
        return [
            'lodging_room_id' => 'integer',
            'check_in' => 'immutable_date:Y-m-d',
            'check_out' => 'immutable_date:Y-m-d',
        ];
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(LodgingRoom::class, 'lodging_room_id');
    }

    protected function nights(): Attribute
    {
        return Attribute::get(fn (): int => (int) $this->check_in->diffInDays($this->check_out));
    }

    /** Has a night in common with the stay. */
    #[Scope]
    protected function overlapping(Builder $query, Stay $stay): void
    {
        $query->where('check_in', '<', $stay->lastDay())->where('check_out', '>', $stay->firstDay());
    }
}
