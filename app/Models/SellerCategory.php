<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ItemKind;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * One of a store's own shelves, for products or for services. It links to
 * one admin category; an item filed here inherits that as its category_id.
 */
#[Fillable(['seller_id', 'kind', 'name', 'category_id', 'sort_order', 'is_active'])]
class SellerCategory extends Model
{
    protected function casts(): array
    {
        return [
            'kind' => ItemKind::class,
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function seller(): BelongsTo
    {
        return $this->belongsTo(Seller::class);
    }

    /** The admin category items filed here are listed, charged and taxed under. */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(Item::class);
    }
}
