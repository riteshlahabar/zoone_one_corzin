<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\BusinessType;
use App\Models\Concerns\StoresRupees;
use App\Support\Money;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Commission held as basis points so the rate is never a float. The slab a line
 * used is snapshotted onto the order, so editing a slab never rewrites history.
 */
#[Fillable([
    'name', 'business_type', 'category_id', 'seller_id', 'rate_bps',
    'flat_fee_paise', 'effective_from', 'effective_to', 'is_active',
])]
class CommissionSlab extends Model
{
    use StoresRupees;

    /** Paise attributes and the DECIMAL rupee columns they are stored in. */
    protected const RUPEE_COLUMNS = [
        'flat_fee_paise' => 'flat_fee',
    ];

    protected function casts(): array
    {
        return [
            'business_type' => BusinessType::class,
            'rate_bps' => 'integer',
            'flat_fee' => 'decimal:2',
            'effective_from' => 'date',
            'effective_to' => 'date',
            'is_active' => 'boolean',
        ];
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

    /**
     * The rate as a column value. An accessor rather than a bespoke table cell
     * because the CRUD kit renders exports through Column::display(): a view
     * cell would show "10.00%" on screen and write 1000 to the spreadsheet.
     */
    protected function rateDisplay(): Attribute
    {
        return Attribute::get(fn (): string => $this->ratePercent());
    }

    /**
     * Which business type this slab prices. A null business_type is not missing
     * data — it is the platform-wide slab any vertical may point its default
     * at — so it must not render as the kit's em dash for an empty cell.
     */
    protected function verticalLabel(): Attribute
    {
        return Attribute::get(
            fn (): string => $this->category_id !== null
                ? 'Category: '.($this->category?->name ?? '#'.$this->category_id)
                : ($this->business_type?->label() ?? 'Every business type'),
        );
    }

    /** Point 76: the marketplace category this slab prices, when it is a category commission. */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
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
