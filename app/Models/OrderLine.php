<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\StoresRupees;
use App\Support\Money;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A snapshot of one item as it was sold. Everything here is written once, at
 * placement, and never updated: no Action in app/Actions/Order touches a line.
 *
 * The commission columns are the charge that was actually made. Read them from
 * here, never by looking the slab up again — effectiveOn() is inclusive at both
 * ends, so a slab boundary day matches two rows.
 */
#[Fillable([
    'order_id', 'item_id', 'item_name', 'unit_label', 'sku', 'hsn_code',
    'unit_price_paise', 'quantity', 'line_total_paise',
    'commission_slab_id', 'commission_rate_bps',
    'commission_flat_fee_paise', 'commission_paise',
    'gst_rate_bps', 'taxable_paise', 'gst_paise', 'discount_paise',
])]
class OrderLine extends Model
{
    use StoresRupees;

    /** Paise attributes and the DECIMAL rupee columns they are stored in. */
    protected const RUPEE_COLUMNS = [
        'unit_price_paise' => 'unit_price',
        'line_total_paise' => 'line_total',
        'commission_flat_fee_paise' => 'commission_flat_fee',
        'commission_paise' => 'commission',
        'taxable_paise' => 'taxable',
        'gst_paise' => 'gst',
        'discount_paise' => 'discount',
    ];

    protected function casts(): array
    {
        return [
            'unit_price' => 'decimal:2',
            'quantity' => 'integer',
            'line_total' => 'decimal:2',
            'commission_rate_bps' => 'integer',
            'commission_flat_fee' => 'decimal:2',
            'commission' => 'decimal:2',
            'discount' => 'decimal:2',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    /** Audit trail only — may be null if the slab row was deleted. */
    public function commissionSlab(): BelongsTo
    {
        return $this->belongsTo(CommissionSlab::class);
    }

    public function unitPrice(): Money
    {
        return Money::fromPaise((int) $this->unit_price_paise);
    }

    public function lineTotal(): Money
    {
        return Money::fromPaise((int) $this->line_total_paise);
    }

    public function commission(): Money
    {
        return Money::fromPaise((int) $this->commission_paise);
    }

    /** This line's share of the order's coupon discount. */
    public function discount(): Money
    {
        return Money::fromPaise((int) $this->discount_paise);
    }

    /** The line's share of the payout: what the seller keeps after discount and commission. */
    public function netToSeller(): Money
    {
        return $this->lineTotal()->subtract($this->discount())->subtract($this->commission());
    }

    /** 1000 bps reads as "10.00%", the same way the slab shows it. */
    public function commissionRatePercent(): string
    {
        return number_format($this->commission_rate_bps / 100, 2).'%';
    }
}
