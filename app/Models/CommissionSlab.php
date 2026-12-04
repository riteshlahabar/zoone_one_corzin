<?php

declare(strict_types=1);

namespace App\Models;

use App\Support\Money;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Commission held as basis points so the rate is never a float. The slab a line
 * used is snapshotted onto the order, so editing a slab never rewrites history.
 */
#[Fillable([
    'name', 'super_category_id', 'seller_id', 'rate_bps',
    'flat_fee_paise', 'effective_from', 'effective_to', 'is_active',
])]
class CommissionSlab extends Model
{
    protected function casts(): array
    {
        return [
            'rate_bps' => 'integer',
            'flat_fee_paise' => 'integer',
            'effective_from' => 'date',
            'effective_to' => 'date',
            'is_active' => 'boolean',
        ];
    }

    public function superCategory(): BelongsTo
    {
        return $this->belongsTo(SuperCategory::class);
    }

    public function seller(): BelongsTo
    {
        return $this->belongsTo(Seller::class);
    }

    public function isSellerOverride(): bool
    {
        return $this->seller_id !== null;
    }

    /** 1000 bps reads as "10.00%". */
    public function ratePercent(): string
    {
        return number_format($this->rate_bps / 100, 2).'%';
    }

    public function flatFee(): Money
    {
        return Money::fromPaise((int) $this->flat_fee_paise);
    }

    /** Commission owed on a line total. Rounding lives in Money. */
    public function commissionOn(Money $lineTotal): Money
    {
        return $lineTotal
            ->percentOf($this->rate_bps / 100)
            ->add($this->flatFee());
    }

    #[Scope]
    protected function effectiveOn(Builder $query, DateTimeInterface $date): void
    {
        $query->where('is_active', true)
            ->whereDate('effective_from', '<=', $date)
            ->where(function (Builder $q) use ($date): void {
                $q->whereNull('effective_to')->orWhereDate('effective_to', '>=', $date);
            });
    }

    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where('is_active', true);
    }
}
