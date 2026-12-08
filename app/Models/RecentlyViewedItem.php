<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * The last time one customer opened one item.
 *
 * No timestamps: viewed_at is the only time that matters, and it moves on
 * every visit. Nothing is fillable — RecordItemViewAction writes every column.
 */
class RecentlyViewedItem extends Model
{
    /** How many views one customer keeps. Older rows are trimmed on record. */
    public const KEEP = 48;

    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'viewed_at' => 'datetime',
        ];
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    #[Scope]
    protected function forCustomer(Builder $query, int $customerId): void
    {
        $query->where('recently_viewed_items.customer_id', $customerId);
    }
}
