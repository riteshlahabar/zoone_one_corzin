<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One extra gallery shot on a service page. The cover stays items.image_path. */
#[Fillable(['item_id', 'path', 'position'])]
class ItemImage extends Model
{
    protected function casts(): array
    {
        return ['position' => 'integer'];
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }
}
