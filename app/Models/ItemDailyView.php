<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * One item's page views on one IST day, guests included.
 *
 * Nothing is fillable: CountItemViewAction writes every column. A customer's
 * own history is RecentlyViewedItem, which this has nothing to do with.
 */
class ItemDailyView extends Model
{
    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'viewed_on' => 'date',
            'views' => 'integer',
        ];
    }
}
