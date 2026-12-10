<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One order's use of a coupon. Released (released_at set) when the order is
 * cancelled or rejected before delivery; a released row no longer counts.
 */
#[Fillable(['coupon_id', 'order_id', 'booking_id', 'customer_id', 'discount_paise'])]
class CouponRedemption extends Model
{
    protected function casts(): array
    {
        return [
            'discount_paise' => 'integer',
            'released_at' => 'datetime',
        ];
    }

    public function coupon(): BelongsTo
    {
        return $this->belongsTo(Coupon::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
