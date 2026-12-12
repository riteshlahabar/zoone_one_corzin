<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\StoresRupees;
use App\Support\Money;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A plan a store pays ZooneOne for. Price in integer paise. */
#[Fillable(['name', 'description', 'price_paise', 'duration_days', 'duration_months', 'is_active'])]
class SubscriptionPlan extends Model
{
    use StoresRupees;

    /** Paise attributes and the DECIMAL rupee columns they are stored in. */
    protected const RUPEE_COLUMNS = [
        'price_paise' => 'price',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'duration_days' => 'integer',
            'duration_months' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(SellerSubscription::class);
    }

    public function price(): Money
    {
        return Money::fromPaise((int) $this->price_paise);
    }

    public function isFree(): bool
    {
        return (int) $this->price_paise === 0;
    }

    /** "1 month", "12 months" — plans run in months (requirement 6.4). */
    protected function durationLabel(): Attribute
    {
        return Attribute::get(fn (): string => self::monthsLabel((int) $this->duration_months));
    }

    public static function monthsLabel(int $months): string
    {
        return $months.' '.str('month')->plural($months);
    }

    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where('is_active', true);
    }

    /** Marketplace categories this plan is offered to; none means every category (answer 4). */
    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class, 'subscription_plan_categories');
    }

    /** Requirement 6.5 + answer 3: the plan fits a store through the store's main category. */
    #[Scope]
    protected function forCategory(Builder $query, ?int $categoryId): void
    {
        $query->where(fn ($q) => $q->whereDoesntHave('categories')
            ->when($categoryId !== null, fn ($q) => $q->orWhereHas('categories', fn ($c) => $c->whereKey($categoryId))));
    }
}
