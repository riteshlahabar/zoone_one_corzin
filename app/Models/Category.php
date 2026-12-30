<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\BusinessType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A node in one vertical's category tree. A category never spans verticals.
 */
#[Fillable([
    'business_type', 'parent_id', 'name', 'slug',
    'image_path', 'sort_order', 'is_active', 'default_gst_rate_id',
])]
class Category extends Model
{
    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'is_active' => 'boolean',
            'business_type' => BusinessType::class,
        ];
    }

    /** Used when a product has no GST rate of its own. Set on marketplace categories only (GstRateResolver). */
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
        return $this->hasMany(self::class, 'parent_id')->orderBy('name');
    }

    /** Stores registered under this marketplace category. */
    public function sellers(): HasMany
    {
        return $this->hasMany(Seller::class);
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

    /** A to Z: the one order categories and subcategories are listed in. */
    #[Scope]
    protected function ordered(Builder $query): void
    {
        $query->orderBy('name');
    }

    /** Marketplace categories of a business type, and their subcategories. */
    #[Scope]
    protected function ofBusinessType(Builder $query, BusinessType $type): void
    {
        $query->where(fn (Builder $q) => $q->where('categories.business_type', $type->value)
            ->orWhereIn('categories.parent_id', fn ($sub) => $sub->select('id')->from('categories as roots')
                ->whereNull('roots.parent_id')->where('roots.business_type', $type->value)));
    }

    /** ofBusinessType() as customers browse: the categories of the types under it too. */
    #[Scope]
    protected function shownUnder(Builder $query, BusinessType $type): void
    {
        $query->where(function (Builder $any) use ($type): void {
            foreach ($type->withTypesUnder() as $each) {
                $any->orWhere(fn (Builder $category) => $category->ofBusinessType($each));
            }
        });
    }

    /** Active itself, and under an active marketplace category when it is a subcategory. */
    #[Scope]
    protected function liveBranch(Builder $query): void
    {
        $query->where('categories.is_active', true)
            ->where(fn (Builder $q) => $q->whereNull('categories.parent_id')
                ->orWhereIn('categories.parent_id', fn ($sub) => $sub->select('id')->from('categories as live_roots')
                    ->whereNull('live_roots.parent_id')->where('live_roots.is_active', true)));
    }

    /** "Product", "Food" or "Service" for a list column; "Not set" until the admin picks one. */
    protected function businessTypeLabel(): Attribute
    {
        return Attribute::get(fn (): string => $this->businessType()?->label() ?? 'Not set');
    }

    /** Its own business type, or its parent's for a subcategory (decision #49). */
    public function businessType(): ?BusinessType
    {
        if ($this->parent_id === null) {
            return $this->business_type;
        }

        return $this->parent?->business_type;
    }
}
