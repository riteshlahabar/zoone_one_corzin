<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\StoresRupees;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One order's or booking's use of a coupon. Released (released_at set) when the
 * order is cancelled or rejected before delivery, or the booking does not go
 * ahead; a released row no longer counts.
 */
#[Fillable(['coupon_id', 'order_id', 'booking_id', 'lodging_booking_id', 'customer_id', 'discount_paise'])]
class CouponRedemption extends Model
{
    use StoresRupees;

    /** Paise attributes and the DECIMAL rupee columns they are stored in. */
    protected const RUPEE_COLUMNS = [
        'discount_paise' => 'discount',
    ];

    protected function casts(): array
    {
        return [
            'discount' => 'decimal:2',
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
