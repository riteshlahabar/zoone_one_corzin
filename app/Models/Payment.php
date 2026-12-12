<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\PaymentStatus;
use App\Models\Concerns\StoresRupees;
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
#[Fillable(['order_id', 'gateway', 'gateway_order_id', 'amount_paise'])]
class Payment extends Model
{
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

    public function amount(): Money
    {
        return Money::fromPaise((int) $this->amount_paise);
    }

    public function isPaid(): bool
    {
        return $this->status->isPaid();
    }

    public function isRefundable(): bool
    {
        return $this->status->isRefundable();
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
