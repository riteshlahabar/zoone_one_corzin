<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\StoresRupees;
use App\Support\Money;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One delivered order inside one settlement, with the amounts as they stood
 * the day it was settled.
 *
 * The figures are copied from the order rather than read through the relation,
 * so a statement a store has already been paid against cannot change.
 */
#[Fillable(['order_id', 'booking_id', 'gross_paise', 'commission_paise', 'net_paise'])]
class PayoutLine extends Model
{
    use StoresRupees;

    /** Paise attributes and the DECIMAL rupee columns they are stored in. */
    protected const RUPEE_COLUMNS = [
        'gross_paise' => 'gross',
        'commission_paise' => 'commission',
        'net_paise' => 'net',
    ];

    protected function casts(): array
    {
        return [
            'gross' => 'decimal:2',
            'commission' => 'decimal:2',
            'net' => 'decimal:2',
        ];
    }

    public function payout(): BelongsTo
    {
        return $this->belongsTo(Payout::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function gross(): Money
    {
        return Money::fromPaise((int) $this->gross_paise);
    }

    public function commission(): Money
    {
        return Money::fromPaise((int) $this->commission_paise);
    }

    public function net(): Money
    {
        return Money::fromPaise((int) $this->net_paise);
    }

    /** @return array<string, int|null> The snapshot one sale contributes. */
    public static function attributesFrom(Order|Booking $sale): array
    {
        return $sale instanceof Booking ? self::attributesFromBooking($sale) : self::attributesFromOrder($sale);
    }

    /** A completed booking (requirement 8.4): settled like an order, store by store. */
    public static function attributesFromBooking(Booking $booking): array
    {
        return [
            'order_id' => null,
            'booking_id' => (int) $booking->id,
            'gross_paise' => (int) $booking->total_paise,
            'commission_paise' => (int) $booking->commission_paise,
            'net_paise' => (int) $booking->seller_payout_paise,
        ];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public static function attributesFromOrder(Order $order): array
    {
        return [
            'order_id' => (int) $order->id,
            // Seller-funded coupons: the sale is what the customer paid for the goods.
            'gross_paise' => (int) $order->items_total_paise - (int) $order->discount_paise,
            'commission_paise' => (int) $order->commission_total_paise,
            'net_paise' => (int) $order->seller_payout_paise,
        ];
    }
}
