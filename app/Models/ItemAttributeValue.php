<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A listing's value for one dynamic attribute. Dropdown: one row with the
 * option. Multiple selection: one row per chosen option. Other types: one row
 * with the text in `value`. A variation row's combination is stored the same way.
 */
#[Fillable(['item_id', 'attribute_id', 'attribute_option_id', 'value'])]
class ItemAttributeValue extends Model
{
    public $timestamps = false;

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    public function attribute(): BelongsTo
    {
        return $this->belongsTo(CatalogAttribute::class, 'attribute_id');
    }

    public function option(): BelongsTo
    {
        return $this->belongsTo(AttributeOption::class, 'attribute_option_id');
    }
}
