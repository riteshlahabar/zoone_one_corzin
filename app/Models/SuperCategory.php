<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\DeliveryType;
use App\Enums\DisplayMode;
use App\Enums\SuperCategoryType;
use App\Models\Concerns\StoresRupees;
use App\Support\Money;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A vertical, created by admin. Never branch on its slug — read its behaviour
 * columns, or resolve handler_key to a FulfilmentStrategy.
 */
#[Fillable([
    'type', 'name', 'slug', 'icon', 'image_path', 'accent_colour', 'sort_order', 'is_active',
    'display_mode', 'delivery_type', 'requires_prescription', 'allows_subscription',
    'min_order_paise', 'handler_key', 'default_commission_slab_id', 'uses_food_type',
])]
class SuperCategory extends Model
{
    use StoresRupees;

    /** Paise attributes and the DECIMAL rupee columns they are stored in. */
    protected const RUPEE_COLUMNS = [
        'min_order_paise' => 'min_order',
    ];

    protected function casts(): array
    {
        return [
            'type' => SuperCategoryType::class,
            'sort_order' => 'integer',
            'is_active' => 'boolean',
            'display_mode' => DisplayMode::class,
            'delivery_type' => DeliveryType::class,
            'requires_prescription' => 'boolean',
            'allows_subscription' => 'boolean',
            // Its items carry a veg / non-veg / egg mark (10-12).
            'uses_food_type' => 'boolean',
            'min_order' => 'decimal:2',
        ];
    }

    public function categories(): HasMany
    {
        return $this->hasMany(Category::class);
    }

    public function rootCategories(): HasMany
    {
        return $this->categories()->whereNull('parent_id');
    }

    public function sellers(): HasMany
    {
        return $this->hasMany(Seller::class);
    }

    public function defaultCommissionSlab(): BelongsTo
    {
        return $this->belongsTo(CommissionSlab::class, 'default_commission_slab_id');
    }

    public function commissionSlabs(): HasMany
    {
        return $this->hasMany(CommissionSlab::class);
    }

    public function minOrder(): Money
    {
        return Money::fromPaise((int) $this->min_order_paise);
    }

    /** The fixed row for a type: Product, Services or Both. */
    public static function forType(SuperCategoryType $type): ?self
    {
        return static::query()->where('type', $type->value)->first();
    }

    /** Whether stores in this super-category take bookings (Services or Both). */
    public function sellsServices(): bool
    {
        return $this->type?->sellsServices() ?? false;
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
}
