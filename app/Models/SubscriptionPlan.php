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
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A plan a store pays ZooneOne for. Price in integer paise. */
#[Fillable(['name', 'description', 'price_paise', 'duration_days', 'is_active'])]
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

    /** "30 days", "1 year" — what a seller reads on the plan card. */
    protected function durationLabel(): Attribute
    {
        return Attribute::get(fn (): string => match (true) {
            $this->duration_days % 365 === 0 => ($this->duration_days / 365).' '.str('year')->plural($this->duration_days / 365),
            default => $this->duration_days.' '.str('day')->plural($this->duration_days),
        });
    }

    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where('is_active', true);
    }
}
