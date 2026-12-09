<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A node in one vertical's category tree. A category never spans verticals.
 */
#[Fillable([
    'super_category_id', 'parent_id', 'name', 'slug',
    'icon', 'image_path', 'sort_order', 'is_active', 'default_gst_rate_id',
])]
class Category extends Model
{
    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function superCategory(): BelongsTo
    {
        return $this->belongsTo(SuperCategory::class);
    }

    /** Used when a product has no GST rate of its own. */
    public function defaultGstRate(): BelongsTo
    {
        return $this->belongsTo(GstRate::class, 'default_gst_rate_id');
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('sort_order')->orderBy('name');
    }

    public function sellers(): BelongsToMany
    {
        return $this->belongsToMany(Seller::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(Item::class);
    }

    public function isRoot(): bool
    {
        return $this->parent_id === null;
    }

    #[Scope]
    protected function roots(Builder $query): void
    {
        $query->whereNull('parent_id');
    }

    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where('is_active', true);
    }

    #[Scope]
    protected function ordered(Builder $query): void
    {
        $query->orderBy('sort_order')->orderBy('name');
    }

    #[Scope]
    protected function inVertical(Builder $query, int $superCategoryId): void
    {
        $query->where('super_category_id', $superCategoryId);
    }
}
