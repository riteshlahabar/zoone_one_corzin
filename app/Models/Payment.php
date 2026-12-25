<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\PaymentStatus;
use App\Models\Concerns\StoresRupees;
use App\Payment\Gateways\OfflineGateway;
use App\Payment\Gateways\RazorpayGateway;
use App\Payment\Gateways\SimulatedGateway;
use App\Support\FieldLabel;
use App\Support\Money;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One payment attempt against one order.
 *
 * status and the gateway's payment, refund and timing columns are absent from
 * $fillable on purpose: they are written by app/Actions/Payment through
 * Concerns/ChangesPaymentStatus, which is the only writer. Nothing may post a
 * payment as paid.
 */
#[Fillable(['order_id', 'booking_id', 'table_booking_id', 'lodging_booking_id', 'gateway', 'gateway_order_id', 'amount_paise'])]
class Payment extends Model
{
    /** Cash on delivery: collected by the store's delivery person (answer 6). */
    public const COD = 'cod';

    use StoresRupees;

    /** Paise attributes and the DECIMAL rupee columns they are stored in. */
    protected const RUPEE_COLUMNS = [
        'amount_paise' => 'amount',
    ];

    /**
     * An attempt exists before the customer has done anything. The column
     * default alone is not read back onto a created model, which would leave
     * status null until the row is refreshed.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'created',
    ];

    protected function casts(): array
    {
        return [
            'status' => PaymentStatus::class,
            'amount' => 'decimal:2',
            'paid_at' => 'datetime',
            'refunded_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /** How the money came, in words: the stored key is never shown. */
    public function gatewayLabel(): string
    {
        return match ($this->gateway) {
            self::COD => 'Cash on delivery',
            RazorpayGateway::KEY => 'Razorpay',
            OfflineGateway::KEY => 'Offline',
            SimulatedGateway::KEY => 'Test payment',
            default => FieldLabel::for((string) $this->gateway),
        };
    }

    public function isOnline(): bool
    {
        return $this->gateway !== self::COD && $this->gateway !== OfflineGateway::KEY;
    }

    /** Consolidated requirements 7.1: a booking paid online. */
    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    /** A restaurant table booking paid online: its charge, or the food ordered with it. */
    public function tableBooking(): BelongsTo
    {
        return $this->belongsTo(TableBooking::class);
    }

    /** A stay at a lodge, always paid online. */
    public function lodgingBooking(): BelongsTo
    {
        return $this->belongsTo(LodgingBooking::class);
    }

    public function amount(): Money
    {
        return Money::fromPaise((int) $this->amount_paise);
    }

    public function isPaid(): bool
    {
        return $this->status->isPaid();
    }

    /**
     * Captured, and nothing sent back yet. After a refund for some products it
     * stays Paid with refunded_at set; SendGatewayRefundAction then allows only
     * what is left of it.
     */
    public function isRefundable(): bool
    {
        return $this->status->isRefundable() && $this->refunded_at === null;
    }

    /** Part of the money went back (returned products); the rest stands. */
    public function isPartRefunded(): bool
    {
        return $this->isPaid() && $this->refunded_at !== null;
    }

    #[Scope]
    protected function forOrder(Builder $query, int $orderId): void
    {
        $query->where('order_id', $orderId);
    }

    /** The one attempt that took money, if any. */
    #[Scope]
    protected function captured(Builder $query): void
    {
        $query->where('status', PaymentStatus::Paid->value);
    }
}
