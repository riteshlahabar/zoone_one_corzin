<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\StoresRupees;
use App\Support\Money;
use App\Support\ServiceDuration;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One service of a booking that has several, as it was booked. Written with
 * the booking; only an agreed new price rewrites its money
 * (AnswerBookingProposalAction).
 */
#[Fillable([
    'booking_id', 'position', 'service_item_id', 'package_item_id',
    'service_name', 'package_name', 'duration_min_minutes', 'duration_max_minutes',
    'price_paise', 'discount_paise',
    'commission_rate_bps', 'commission_flat_fee_paise', 'commission_paise',
])]
class BookingService extends Model
{
    use StoresRupees;

    /** Paise attributes and the DECIMAL rupee columns they are stored in. */
    protected const RUPEE_COLUMNS = [
        'price_paise' => 'price',
        'discount_paise' => 'discount',
        'commission_flat_fee_paise' => 'commission_flat_fee',
        'commission_paise' => 'commission',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'discount' => 'decimal:2',
            'commission_flat_fee' => 'decimal:2',
            'commission' => 'decimal:2',
            'commission_rate_bps' => 'integer',
            'duration_min_minutes' => 'integer',
            'duration_max_minutes' => 'integer',
        ];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Item::class, 'service_item_id');
    }

    public function price(): Money
    {
        return Money::fromPaise((int) $this->price_paise);
    }

    public function duration(): ServiceDuration
    {
        return new ServiceDuration($this->duration_min_minutes, $this->duration_max_minutes);
    }
}
